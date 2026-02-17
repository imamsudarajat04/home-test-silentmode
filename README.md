# 🚀 Quick Start Guide

## Urutan Menjalankan Project

### 1️⃣ Start Server (Laravel)

```bash
# Terminal 1
php artisan serve
```

**Output:**
```
INFO  Server running on [http://127.0.0.1:8000]
```

✅ **Server siap menerima request**

---

### 2️⃣ Start Queue Worker (Optional tapi Recommended)

```bash
# Terminal 2
php artisan queue:work redis
```

**Fungsi:** Process background jobs (jika ada)

---

### 3️⃣ Start Client Agent (On-Premise Client)

```bash
# Terminal 3
cd client-agent
php client-agent.php
```

**Output:**
```
Client Agent Starting...
Client ID: 9d1f8c2a-3b4e-4f5a-8c9d-1e2f3a4b5c6d
Server URL: http://localhost:8000
Registering client with server...
✓ Client registered successfully
Listening for download requests...
Press Ctrl+C to stop
```

✅ **Client agent sekarang:**
- Polling setiap 2 detik ke `/api/downloads`
- Heartbeat setiap 30 detik ke `/api/agent/heartbeat`
- Siap menerima download request

---

### 4️⃣ Trigger Download via API

```bash
# Terminal 4 (atau Postman/Insomnia)

# Step 1: Buat test file
dd if=/dev/urandom of=$HOME/test_file.txt bs=1M count=10

# Step 2: Get Client ID
curl http://localhost:8000/api/clients | jq

# Step 3: Trigger download
curl -X POST http://localhost:8000/api/downloads/trigger \
  -H "Content-Type: application/json" \
  -d '{
    "client_id": "9d1f8c2a-3b4e-4f5a-8c9d-1e2f3a4b5c6d",
    "file_path": "/Users/macair/test_file.txt"
  }'
```

**Response:**
```json
{
  "success": true,
  "data": {
    "job_id": "job-ABC123",
    "status": "pending"
  }
}
```

---

### 5️⃣ Monitor Progress

```bash
# Check status
curl http://localhost:8000/api/downloads/job-ZxtRj1uIxiEx | jq

# Watch real-time
watch -n 1 'curl -s http://localhost:8000/api/downloads/job-ZxtRj1uIxiEx | jq ".data | {status, progress}"'
```

---

## 📊 Apa Yang Terjadi?

```
┌─────────────┐         ┌─────────────┐         ┌─────────────┐
│   Server    │         │ Client Agent│         │  Your API   │
│  (Laravel)  │         │   (PHP)     │         │   Call      │
└──────┬──────┘         └──────┬──────┘         └──────┬──────┘
       │                       │                       │
       │◄──────polling─────────┤ (every 2s)            │
       │                       │                       │
       │◄──────heartbeat───────┤ (every 30s)           │
       │                       │                       │
       │◄──────────────────────────trigger download────┤
       │                       │                       │
       │───job created────────►│                       │
       │                       │                       │
       │◄──────chunk 1─────────┤                       │
       │◄──────chunk 2─────────┤                       │
       │◄──────chunk N─────────┤                       │
       │                       │                       │
       │───completed──────────►│                       │
       │                       │                       │
```

---

## ❓ FAQ

### Q: Apakah harus start client agent dulu?

**A:** **YA!** Client agent harus running sebelum trigger download, karena:
- Server butuh client yang ONLINE untuk assign job
- Client agent yang akan upload file ke server
- Tanpa client agent, job akan stuck di status PENDING

### Q: Berapa lama client agent harus running?

**A:** Selama Anda ingin client tersebut available untuk download. Dalam production:
- Client agent running 24/7 di on-premise server
- Auto-restart jika crash (pakai systemd/supervisor)

### Q: Bisa trigger download tanpa client agent?

**A:** Bisa trigger API-nya, tapi job akan stuck di PENDING sampai client agent online.

### Q: Bagaimana cara stop semua?

**A:**
```bash
# Stop client agent
pkill -f "client-agent.php"

# Stop queue worker
Ctrl+C di terminal queue:work

# Stop server
Ctrl+C di terminal php artisan serve
```

---

## 🎯 Summary

**Urutan Start:**
1. ✅ Server (`php artisan serve`)
2. ✅ Queue Worker (`php artisan queue:work`) - Optional
3. ✅ Client Agent (`php client-agent.php`) - **WAJIB**
4. ✅ API Call (trigger download)

**Urutan Stop:**
1. Stop API calls
2. Stop Client Agent (Ctrl+C atau `pkill`)
3. Stop Queue Worker (Ctrl+C)
4. Stop Server (Ctrl+C)
