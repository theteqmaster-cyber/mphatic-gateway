#!/usr/bin/env python3
import os
import sys
import time
import sqlite3
import socket
import subprocess
from datetime import datetime

DB_PATH = "/var/www/html/ci.sqlite"
POLL_INTERVAL = 1 # 1 second resolution
HIGH_TRAFFIC_THRESHOLD = 200 * 1024 # 200 KB/s threshold
MIN_SPIKE_BYTES = 10 * 1024 * 1024 # 10 MB
MAX_SPIKE_DURATION = 60 # 60 seconds max per log chunk

resolve_cache = {}

def get_default_interface():
    try:
        with open("/proc/net/route", "r") as f:
            for line in f:
                parts = line.split()
                if len(parts) >= 2 and parts[1] == "00000000":
                    return parts[0]
    except Exception as e:
        print(f"Error reading route: {e}")
    return "wlp1s0"

def get_interface_bytes(interface):
    try:
        with open("/proc/net/dev", "r") as f:
            for line in f:
                if interface in line:
                    cleaned = line.replace(interface + ":", "")
                    fields = cleaned.strip().split()
                    rx = int(fields[0])
                    tx = int(fields[8])
                    return rx + tx
    except Exception as e:
        print(f"Error reading dev: {e}")
    return 0

def is_private_ip(ip):
    if ip.startswith("::ffff:"):
        ip = ip.replace("::ffff:", "")
    
    if not ip:
        return True
    if ip == "::" or ip == "::1":
        return True
    if ip.startswith("127.") or ip.startswith("192.168.") or ip.startswith("10."):
        return True
    if ip.startswith("172.16.") or ip.startswith("172.17.") or ip.startswith("172.18.") or ip.startswith("172.19.") or ip.startswith("172.2") or ip.startswith("172.3"):
        return True
    if ip.startswith("fe80:"):
        return True
    return False

def resolve_ip(ip):
    if ip.startswith("::ffff:"):
        ip = ip.replace("::ffff:", "")
        
    if ip in resolve_cache:
        return resolve_cache[ip]
    try:
        socket.setdefaulttimeout(1.0)
        host, _, _ = socket.gethostbyaddr(ip)
        
        # Simplify common domains
        display = host
        if "google" in host:
            display = "google"
        elif "animepahe" in host:
            display = "animepahe"
        elif "github" in host:
            display = "github"
        elif "netflix" in host:
            display = "netflix"
        elif "fast.com" in host or "netflix.com" in host:
            display = "fast.com"
        elif "myliquidhome" in host:
            display = "myliquidhome"
        elif "whatsapp" in host:
            display = "whatsapp"
        elif "cloudflare" in host:
            display = "cloudflare"
        
        resolve_cache[ip] = display
        return display
    except:
        resolve_cache[ip] = ip
        return ip

def get_active_external_hosts():
    hosts = set()
    try:
        result = subprocess.run(["ss", "-tun"], capture_output=True, text=True)
        for line in result.stdout.splitlines()[1:]:
            parts = line.split()
            if len(parts) >= 5:
                peer = parts[4]
                if "]" in peer:
                    ip = peer.split("]")[0].replace("[", "")
                else:
                    ip = peer.split(":")[0]
                
                if ip and not is_private_ip(ip):
                    resolved = resolve_ip(ip)
                    hosts.add(resolved)
    except Exception as e:
        print(f"Error checking connections: {e}")
    return hosts

def get_severity(num_bytes):
    mb = num_bytes / (1024 * 1024)
    if mb >= 3072: # 3 GB
        return "extreme"
    elif mb >= 1536: # 1.5 GB
        return "critical"
    elif mb >= 500:
        return "high"
    elif mb >= 100:
        return "medium"
    else:
        return "mild"

def init_db():
    conn = sqlite3.connect(DB_PATH)
    cursor = conn.cursor()
    cursor.execute("""
        CREATE TABLE IF NOT EXISTS network_spikes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
            bytes INTEGER,
            interface TEXT,
            severity TEXT,
            destinations TEXT
        )
    """)
    cursor.execute("PRAGMA journal_mode=WAL")
    conn.commit()
    conn.close()

def log_spike(bytes_transferred, interface, destinations):
    try:
        conn = sqlite3.connect(DB_PATH)
        cursor = conn.cursor()
        severity = get_severity(bytes_transferred)
        dest_str = ", ".join(sorted(list(destinations))) if destinations else "Unknown Host"
        
        cursor.execute("""
            INSERT INTO network_spikes (bytes, interface, severity, destinations)
            VALUES (?, ?, ?, ?)
        """, (bytes_transferred, interface, severity, dest_str))
        conn.commit()
        conn.close()
        print(f"Logged Spike: {bytes_transferred / 1024 / 1024:.2f} MB on {interface} ({severity}) -> {dest_str}")
    except Exception as e:
        print(f"Error logging to db: {e}")

def main():
    print("Starting CI Network Monitor...")
    init_db()
    
    interface = get_default_interface()
    print(f"Monitoring default interface: {interface}")
    
    last_bytes = get_interface_bytes(interface)
    
    spike_accumulated_bytes = 0
    spike_connections = set()
    is_spiking = False
    spike_start_time = None
    
    while True:
        try:
            time.sleep(POLL_INTERVAL)
            
            current_interface = get_default_interface()
            if current_interface != interface:
                print(f"Interface changed from {interface} to {current_interface}")
                interface = current_interface
                last_bytes = get_interface_bytes(interface)
                
            current_bytes = get_interface_bytes(interface)
            if last_bytes == 0:
                last_bytes = current_bytes
                continue
                
            delta = current_bytes - last_bytes
            if delta < 0:
                delta = 0
                
            last_bytes = current_bytes
            
            if delta > HIGH_TRAFFIC_THRESHOLD:
                if not is_spiking:
                    is_spiking = True
                    spike_start_time = time.time()
                    print("High traffic detected. Starting spike accumulation...")
                
                spike_accumulated_bytes += delta
                active_hosts = get_active_external_hosts()
                spike_connections.update(active_hosts)
                
                # Check if ongoing spike needs chunk logging
                if time.time() - spike_start_time > MAX_SPIKE_DURATION:
                    if spike_accumulated_bytes >= MIN_SPIKE_BYTES:
                        log_spike(spike_accumulated_bytes, interface, spike_connections)
                        # Reset for next chunk
                        spike_accumulated_bytes = 0
                        spike_start_time = time.time()
            else:
                if is_spiking:
                    if spike_accumulated_bytes >= MIN_SPIKE_BYTES:
                        log_spike(spike_accumulated_bytes, interface, spike_connections)
                    else:
                        print(f"Sub-threshold activity discarded: {spike_accumulated_bytes / 1024 / 1024:.2f} MB")
                    
                    is_spiking = False
                    spike_accumulated_bytes = 0
                    spike_connections = set()
                    spike_start_time = None
                    
        except KeyboardInterrupt:
            print("Stopping...")
            break
        except Exception as e:
            print(f"Error in main loop: {e}")
            time.sleep(POLL_INTERVAL)

if __name__ == "__main__":
    main()
