import React, { useEffect, useState, useCallback } from "react";
import { Archive, CheckCircle2, Pencil, Plus, ScanBarcode } from "lucide-react";
import { Modal } from "../../components/ui/Modal";
import { Status } from "../../components/ui/Status";
import { useAuth } from "../../context/AuthContext";
import { useToast } from "../../context/ToastContext";
import { formatIDR } from "../../mockData";
import { api } from "../../lib/apiClient";
import { BarcodeScannerModal } from "../../components/ui/BarcodeScannerModal";

export function ProductsTab() {
    const { activeOutlet } = useAuth();
    const toast = useToast();
    const [products, setProducts] = useState([]);
    const [stockMap, setStockMap] = useState({});
    const [categories, setCategories] = useState([]);
    const [loading, setLoading] = useState(true);

    // KITA SATUKAN STATE: modal sekarang berfungsi sebagai penyimpan data form (Controlled Component)
    const [modal, setModal] = useState(null); 
    const [scannerOpen, setScannerOpen] = useState(false);
    const [submitting, setSubmitting] = useState(false);

    const loadData = useCallback(async () => {
        setLoading(true);
        try {
            const outletId = activeOutlet?.id;
            const [productsRes, catalogRes, categoriesRes] = await Promise.all([
                api.get("/products", { include_inactive: true, outlet_id: outletId }),
                api.get("/catalog", { outlet_id: outletId }),
                api.get("/categories", { outlet_id: outletId }),
            ]);
            setProducts(productsRes.products);
            setCategories(categoriesRes.categories);
            const map = {};
            catalogRes.products.forEach((p) => {
                map[p.id] = p.stok_tersedia;
            });
            setStockMap(map);
        } catch (err) {
            toast(err.message || "Gagal memuat produk", "danger");
        } finally {
            setLoading(false);
        }
    }, [toast, activeOutlet]);

    useEffect(() => {
        loadData();
    }, [loadData]);

    // FUNGSI BARU: Menyimpan setiap ketikan user ke dalam state modal
    const handleFormChange = (e) => {
        const { name, value } = e.target;
        setModal((prev) => ({ ...prev, [name]: value }));
    };

    // FUNGSI DIPERBAIKI: Dibungkus useCallback agar kamera scanner tidak mati-nyala (restart)
    const handleBarcodeDetected = useCallback((text) => {
        setModal((prev) => ({ ...prev, barcode: text }));
        setScannerOpen(false);
        toast(`Barcode terdeteksi: ${text}`);
    }, [toast]);

    const save = async (e) => {
        e.preventDefault();
        setSubmitting(true);
        
        // Kita tidak perlu lagi FormData, langsung ambil dari state 'modal'
        const payload = {
            category_id: Number(modal.category_id),
            sku: modal.sku,
            barcode: modal.barcode || null,
            nama: modal.nama,
            unit: modal.unit,
            harga: Number(modal.harga),
            track_stock: true,
            outlet_id: activeOutlet?.id,
        };
        
        try {
            if (modal.id) { // Mode Edit
                await api.put(`/products/${modal.id}`, payload);
                toast("Produk berhasil diperbarui");
            } else { // Mode Tambah Baru
                const res = await api.post("/products", payload);
                const stokAwal = Number(modal.stok_awal || 0);
                if (stokAwal > 0) {
                    await api.post(
                        `/products/${res.product.id}/initial-stock`,
                        { jumlah: stokAwal, outlet_id: activeOutlet?.id },
                    );
                }
                toast("Produk berhasil dibuat");
            }
            setModal(null);
            await loadData();
        } catch (err) {
            toast(err.message || "Gagal menyimpan produk", "danger");
        } finally {
            setSubmitting(false);
        }
    };

    const archive = async (p) => {
        try {
            await api.post(`/products/${p.id}/archive`, { outlet_id: activeOutlet?.id });
            toast("Produk diarsipkan");
            await loadData();
        } catch (err) {
            toast(err.message || "Gagal mengarsipkan produk", "danger");
        }
    };

    const reactivate = async (p) => {
        try {
            await api.post(`/products/${p.id}/reactivate`, { outlet_id: activeOutlet?.id });
            toast("Produk diaktifkan kembali");
            await loadData();
        } catch (err) {
            toast(err.message || "Gagal mengaktifkan produk", "danger");
        }
    };

    if (loading) return <div className="p-6 text-sm text-slate-500">Memuat produk...</div>;

    return (
        <>
            <div className="card overflow-hidden">
                <div className="flex flex-col sm:flex-row sm:items-center justify-between p-4 gap-3">
                    <div>
                        <h3 className="text-sm font-bold">Manajemen Produk</h3>
                        <p className="mt-1 text-xs text-slate-500">
                            {products.length} produk
                        </p>
                    </div>
                    <button
                        className="btn-primary"
                        disabled={categories.length === 0}
                        title={categories.length === 0 ? "Buat kategori dulu di tab Kategori sebelum menambah produk" : undefined}
                        onClick={() => {
                            if (categories.length === 0) {
                                toast('Outlet ini belum punya kategori. Buat kategori dulu di tab "Kategori".', "danger");
                                return;
                            }
                            // Inisialisasi state form saat nambah produk
                            setModal({
                                nama: "",
                                sku: "",
                                barcode: "",
                                category_id: categories[0].id,
                                unit: "pcs",
                                harga: "",
                                stok_awal: 0
                            });
                        }}
                    >
                        <Plus size={15} />
                        Tambah Produk
                    </button>
                </div>
                <div className="overflow-x-auto">
                <table className="w-full min-w-[700px]">
                    <thead className="table-head">
                        <tr>
                            <th className="px-4 py-3">Produk</th>
                            <th>Kategori</th>
                            <th>Unit</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th>Status</th>
                            <th className="pr-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        {products.map((p) => (
                            <tr key={p.id}>
                                <td className="table-cell">
                                    <div className="font-semibold">{p.nama}</div>
                                    <div className="text-[10px] text-slate-400">{p.sku}</div>
                                </td>
                                <td className="table-cell">{p.category?.nama ?? "-"}</td>
                                <td className="table-cell">{p.unit}</td>
                                <td className="table-cell font-semibold">{formatIDR(p.harga)}</td>
                                <td className="table-cell">
                                    {p.is_active ? (stockMap[p.id] ?? "—") : "—"}
                                </td>
                                <td className="table-cell">
                                    <Status value={p.is_active ? "Aktif" : "Nonaktif"} />
                                </td>
                                <td className="table-cell text-right">
                                    <button
                                        className="mr-2 rounded-md border p-2"
                                        onClick={() => setModal({
                                            ...p,
                                            category_id: p.category?.id || (categories[0]?.id ?? ""),
                                        })}
                                        aria-label={`Edit produk ${p.nama}`}
                                    >
                                        <Pencil size={14} />
                                    </button>
                                    {p.is_active ? (
                                        <button
                                            className="rounded-md border p-2 text-red-500"
                                            onClick={() => archive(p)}
                                            aria-label={`Arsipkan produk ${p.nama}`}
                                        >
                                            <Archive size={14} />
                                        </button>
                                    ) : (
                                        <button
                                            className="rounded-md border p-2 text-emerald-600"
                                            onClick={() => reactivate(p)}
                                            aria-label={`Aktifkan kembali produk ${p.nama}`}
                                        >
                                            <CheckCircle2 size={14} />
                                        </button>
                                    )}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
                </div>
            </div>

            <Modal
                open={!!modal}
                title={modal?.id ? "Edit Produk" : "Tambah Produk"}
                onClose={() => setModal(null)}
            >
                {/* Perhatikan bahwa semua defaultValue sudah diganti menjadi value dan ditambahkan onChange */}
                <form onSubmit={save} className="grid grid-cols-2 gap-4">
                    <div className="col-span-2">
                        <label className="label">Nama produk</label>
                        <input
                            name="nama"
                            required
                            className="input"
                            value={modal?.nama || ""}
                            onChange={handleFormChange}
                        />
                    </div>
                    <div>
                        <label className="label">SKU</label>
                        <input
                            name="sku"
                            required
                            className="input"
                            value={modal?.sku || ""}
                            onChange={handleFormChange}
                        />
                    </div>
                    <div>
                        <label className="label">Barcode (opsional)</label>
                        <div className="flex gap-2">
                            <input
                                name="barcode"
                                className="input"
                                autoComplete="off"
                                value={modal?.barcode || ""}
                                onChange={handleFormChange}
                            />
                            <button 
                                type="button" 
                                className="btn-secondary shrink-0 px-3" 
                                onClick={() => setScannerOpen(true)}
                            >
                                <ScanBarcode size={16} />
                            </button>
                        </div>
                    </div>
                    <div>
                        <label className="label">Kategori</label>
                        <select
                            name="category_id"
                            required
                            className="input"
                            value={modal?.category_id || ""}
                            onChange={handleFormChange}
                        >
                            {categories.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {c.nama}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <label className="label">Unit</label>
                        <input
                            name="unit"
                            required
                            className="input"
                            value={modal?.unit || ""}
                            onChange={handleFormChange}
                        />
                    </div>
                    <div>
                        <label className="label">Harga</label>
                        <input
                            name="harga"
                            type="number"
                            required
                            className="input"
                            value={modal?.harga || ""}
                            onChange={handleFormChange}
                        />
                    </div>
                    {!modal?.id && (
                        <div>
                            <label className="label">Stok awal</label>
                            <input
                                name="stok_awal"
                                type="number"
                                className="input"
                                value={modal?.stok_awal || ""}
                                onChange={handleFormChange}
                            />
                        </div>
                    )}
                    <div className="col-span-2 flex justify-end gap-2">
                        <button
                            type="button"
                            className="btn-secondary"
                            onClick={() => setModal(null)}
                        >
                            Batal
                        </button>
                        <button className="btn-primary" disabled={submitting}>
                            {submitting ? "Menyimpan..." : "Simpan Produk"}
                        </button>
                    </div>
                </form>
            </Modal>

            <BarcodeScannerModal
                open={scannerOpen}
                onClose={() => setScannerOpen(false)}
                onDetected={handleBarcodeDetected}
            />
        </>
    );
}