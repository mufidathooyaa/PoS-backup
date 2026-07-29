import { api } from "./apiClient";

export const CACHE_KEY = "pos_offline_cache";
export const QUEUE_KEY = "pos_offline_queue";

// ========================
// FUNGSI CACHE (GET)
// ========================
export function saveCache(key, data) {
  try {
    const raw = localStorage.getItem(CACHE_KEY);
    const cache = raw ? JSON.parse(raw) : {};
    cache[key] = data;
    localStorage.setItem(CACHE_KEY, JSON.stringify(cache));
  } catch (err) {
    console.error("Gagal menyimpan cache offline", err);
  }
}

export function getCache(key) {
  try {
    const raw = localStorage.getItem(CACHE_KEY);
    const cache = raw ? JSON.parse(raw) : {};
    return cache[key] || null;
  } catch (err) {
    console.error("Gagal membaca cache offline", err);
    return null;
  }
}

// ========================
// FUNGSI ANTRIAN (POST)
// ========================
export function getOfflineQueue() {
  try {
    const raw = localStorage.getItem(QUEUE_KEY);
    return raw ? JSON.parse(raw) : [];
  } catch (err) {
    return [];
  }
}

export function addToOfflineQueue(transactionPayload) {
  try {
    const queue = getOfflineQueue();
    // Tambahkan info timestamp dan mark agar tahu ini offline
    queue.push({
      ...transactionPayload,
      is_offline: true,
      offline_timestamp: new Date().toISOString(),
      // Kita buat mock transaksi untuk dikembalikan ke UI agar struk bisa diprint
      _mockResult: {
        nomor_transaksi: "OFFLINE-" + Math.floor(Math.random() * 10000),
        timestamp: new Date().toISOString(),
        items: transactionPayload.items.map((it, i) => ({
          id: i,
          jumlah: it.jumlah,
          harga_satuan: 0, // di ui sudah dihitung, mock ini cuma formalitas (bisa dimaksimalkan jika perlu)
          total_baris: 0,
        })),
        grand_total: transactionPayload.jumlah_dibayar
      }
    });
    localStorage.setItem(QUEUE_KEY, JSON.stringify(queue));
  } catch (err) {
    console.error("Gagal menyimpan antrian", err);
  }
}

export function removeOfflineQueueItem(idempotencyKey) {
  try {
    const queue = getOfflineQueue();
    const newQueue = queue.filter(q => q.idempotency_key !== idempotencyKey);
    localStorage.setItem(QUEUE_KEY, JSON.stringify(newQueue));
  } catch (err) {
    console.error("Gagal hapus antrian", err);
  }
}

// ========================
// FUNGSI SINKRONISASI 
// ========================
export async function syncOfflineQueue() {
  const queue = getOfflineQueue();
  if (queue.length === 0) return 0;

  let successCount = 0;

  for (const item of queue) {
    try {
      const payload = { ...item };
      delete payload.is_offline;
      delete payload.offline_timestamp;
      delete payload._mockResult;

      await api.post("/transactions", payload);
      
      removeOfflineQueueItem(item.idempotency_key);
      successCount++;
    } catch (err) {
      console.error("Gagal sinkronisasi transaksi offline", item.idempotency_key, err);
      // Jika terjadi error validasi (4xx), lebih baik antrian dihapus daripada stuck. 
      // (Kecuali 401 Unauthorized / 429 Too Many Requests)
      if (err.status >= 400 && err.status < 500 && err.status !== 401 && err.status !== 429) {
        removeOfflineQueueItem(item.idempotency_key);
      } else {
        // Network error atau 5xx, hentikan proses sinkronisasi sementara
        break;
      }
    }
  }

  return successCount;
}
