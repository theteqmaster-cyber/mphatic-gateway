#!/usr/bin/env python3
"""
mdns_unicast_helper.py — High-Reliability mDNS & Unicast DNS Responder for Android / Galaxy A17.

Background & Root Cause:
  Modern Android (Android 13/14+ / One UI 6 on Samsung Galaxy A17) queries mDNS using unicast
  query sockets (non-zero QID, separate sockets for IPv4 Type A and IPv6 Type AAAA).
  1. Linux's default avahi-daemon ONLY transmits responses to 224.0.0.251:5353 multicast, which
     the Galaxy A17's Wi-Fi chip discards in power-saving mode (no MulticastLock held by browsers).
  2. When Android queries Type AAAA (IPv6) and receives a malformed or mismatched question section,
     or receives Class 0x8001 (mDNS cache-flush bit) on a unicast socket, Bionic libc rejects it.
  3. By sending proper unicast DNS responses:
     - Type A queries receive an authoritative A record for 192.168.0.10 (Class 1 IN).
     - Type AAAA queries receive an authoritative NOERROR with ANCOUNT=0, instructing Android's
       network stack that no IPv6 address exists, forcing immediate fallback to IPv4!
"""

import os
import re
import socket
import struct
import subprocess
import time
import select

MCAST_GRP = '224.0.0.251'
MCAST_PORT = 5353


def get_current_lan_ip() -> str:
    try:
        out = subprocess.check_output(["ip", "-o", "-4", "addr", "show", "up"], text=True, timeout=1.0)
        for line in out.splitlines():
            m = re.match(r"^\d+:\s+(\S+)\s+inet\s+([0-9.]+)/", line.strip())
            if not m:
                continue
            iface, addr = m.group(1), m.group(2)
            if iface == "lo" or re.match(r"^(docker|br-|veth|virbr|tun|tap|wg|tailscale)", iface, re.I):
                continue
            if addr.startswith("127."):
                continue
            if re.match(r"^(wl|wlan|eth|en)", iface, re.I):
                return addr
    except Exception:
        pass
    return "192.168.0.10"


def build_response(lan_ip: str, qid: int, qname_bytes: bytes, qtype: int) -> bytes:
    """
    Build RFC-compliant DNS/mDNS response tailored to the client query:
    - If qid == 0: RFC 6762 standard multicast mDNS response (QDCOUNT=0, Class 0x8001).
    - If qid != 0 and qtype == 28 (AAAA): Return NOERROR with QDCOUNT=1, ANCOUNT=0 (No IPv6).
    - If qid != 0 and qtype in (1, 255): Return authoritative A record with QDCOUNT=1, ANCOUNT=1 (Class 1).
    """
    ip_packed = socket.inet_aton(lan_ip)
    default_name = b'\x07mphatic\x05local\x00'
    qname = qname_bytes if qname_bytes else default_name

    if qid == 0:
        # Standard RFC 6762 mDNS multicast response
        hdr = struct.pack("!HHHHHH", 0, 0x8400, 0, 1, 0, 0)
        ans = default_name + struct.pack("!HHIH", 1, 0x8001, 120, 4) + ip_packed
        return hdr + ans

    if qtype == 28:
        # Type AAAA (IPv6): Return NOERROR with ANCOUNT=0 so client immediately uses IPv4
        hdr = struct.pack("!HHHHHH", qid, 0x8400, 1, 0, 0, 0)
        qd = qname + struct.pack("!HH", 28, 1)  # Type AAAA, Class IN
        return hdr + qd

    # Type A (1) or ANY (255) unicast response
    hdr = struct.pack("!HHHHHH", qid, 0x8400, 1, 1, 0, 0)
    qd = qname + struct.pack("!HH", 1, 1)  # Type A, Class IN
    ans = b'\xc0\x0c' + struct.pack("!HHIH", 1, 1, 120, 4) + ip_packed  # Class 1 (IN)
    return hdr + qd + ans


def parse_query(data: bytes) -> tuple:
    """Extract (qid, qname, qname_raw, qtype, qclass) from DNS packet."""
    if len(data) < 12:
        return 0, "", b"", 1, 1

    qid = struct.unpack("!H", data[:2])[0]
    labels = []
    curr = 12
    try:
        while curr < len(data):
            length = data[curr]
            if length == 0:
                curr += 1
                break
            if length >= 192:  # Pointer
                curr += 2
                break
            curr += 1
            label = data[curr:curr+length].decode('utf-8', errors='ignore').lower()
            labels.append(label)
            curr += length

        qname = ".".join(labels)
        qname_raw = data[12:curr]

        qtype, qclass = 1, 1
        if curr + 4 <= len(data):
            qtype, qclass = struct.unpack("!HH", data[curr:curr+4])
            qclass = qclass & 0x7FFF  # Mask out unicast-response QU bit

        return qid, qname, qname_raw, qtype, qclass
    except Exception:
        return qid, "", b"", 1, 1


def warm_phone_arps(lan_ip: str):
    """Keep active ARP cache alive for connected phones so Wi-Fi station links don't sleep."""
    try:
        out = subprocess.check_output(["ip", "neighbor", "show"], text=True, timeout=1.0)
        for line in out.splitlines():
            parts = line.split()
            if len(parts) >= 4 and parts[0].startswith("192.168.0."):
                ip = parts[0]
                if ip not in ["192.168.0.1", lan_ip]:
                    try:
                        ping_sock = socket.socket(socket.AF_INET, socket.SOCK_DGRAM)
                        ping_sock.sendto(b'', (ip, 54321))
                        ping_sock.close()
                    except Exception:
                        pass
    except Exception:
        pass


def main():
    print("[mDNS Helper] Starting Adaptive Unicast & Multicast mDNS Daemon...")
    lan_ip = get_current_lan_ip()
    print(f"[mDNS Helper] Active Gateway LAN IP: {lan_ip}")

    sock = socket.socket(socket.AF_INET, socket.SOCK_DGRAM, socket.IPPROTO_UDP)
    sock.setsockopt(socket.SOL_SOCKET, socket.SO_REUSEADDR, 1)
    try:
        sock.setsockopt(socket.SOL_SOCKET, socket.SO_REUSEPORT, 1)
    except Exception as e:
        print(f"[mDNS Helper] SO_REUSEPORT error: {e}")

    sock.bind(('0.0.0.0', MCAST_PORT))

    try:
        mreq = struct.pack("4sl", socket.inet_aton(MCAST_GRP), socket.INADDR_ANY)
        sock.setsockopt(socket.IPPROTO_IP, socket.IP_ADD_MEMBERSHIP, mreq)
        print("[mDNS Helper] Joined 224.0.0.251 multicast group.")
    except Exception as e:
        print(f"[mDNS Helper] Multicast membership warning: {e}")

    sock.setblocking(False)
    last_arp_warm = 0.0
    last_ip_check = time.time()

    while True:
        try:
            now = time.time()

            # Refresh LAN IP every 30 seconds
            if now - last_ip_check > 30.0:
                lan_ip = get_current_lan_ip()
                last_ip_check = now

            # Warm phone ARPs every 8 seconds
            if now - last_arp_warm > 8.0:
                warm_phone_arps(lan_ip)
                last_arp_warm = now

            r, _, _ = select.select([sock], [], [], 1.0)
            if not r:
                continue

            data, client_addr = sock.recvfrom(2048)
            if len(data) < 12:
                continue

            client_ip, client_port = client_addr
            if client_ip in ["127.0.0.1", lan_ip]:
                continue

            # Check if this packet is a query (QR bit == 0)
            flags = struct.unpack("!H", data[2:4])[0]
            if (flags & 0x8000) != 0:
                continue

            qid, qname, qname_raw, qtype, qclass = parse_query(data)

            if "mphatic" in qname or qname == "":
                type_label = "A" if qtype == 1 else ("AAAA" if qtype == 28 else str(qtype))
                print(f"[mDNS Helper] Intercepted {type_label} query for '{qname}' from {client_ip}:{client_port} (qid={qid:#x})")

                resp = build_response(lan_ip, qid, qname_raw, qtype)

                # 1. DIRECT UNICAST RESPONSE to phone socket
                try:
                    sock.sendto(resp, (client_ip, client_port))
                    # Duplicate 15ms later to survive 2.4GHz Wi-Fi packet drops
                    time.sleep(0.015)
                    sock.sendto(resp, (client_ip, client_port))
                except Exception as e:
                    print(f"[mDNS Helper] Error sending unicast to {client_ip}: {e}")

                # 2. MULTICAST RESPONSE to 224.0.0.251
                try:
                    mcast_resp = build_response(lan_ip, 0, qname_raw, 1)
                    sock.sendto(mcast_resp, (MCAST_GRP, MCAST_PORT))
                except Exception:
                    pass

        except Exception as e:
            time.sleep(0.05)


if __name__ == "__main__":
    main()
