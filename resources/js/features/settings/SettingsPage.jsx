import React, { useEffect, useState, useCallback } from "react";
import { PageHeader } from "../../components/ui/PageHeader";
import { Status } from "../../components/ui/Status";
import { Modal } from "../../components/ui/Modal";
import { useToast } from "../../context/ToastContext";
import { api } from "../../lib/apiClient";
import { Archive, Check, Edit2, Plus, Percent, DollarSign, Tag } from "lucide-react";
import { formatIDR } from "../../mockData";

export function SettingsPage() {
  const toast = useToast();
  const [activeTab, setActiveTab] = useState("discount");

  const [discountRules, setDiscountRules] = useState([]);
  const [taxRules, setTaxRules] = useState([]);
  const [products, setProducts] = useState([]);
  const [loading, setLoading] = useState(true);

  // Modal State
  const [modalOpen, setModalOpen] = useState(false);
  const [modalType, setModalType] = useState(""); // "discount" | "tax"
  const [editing, setEditing] = useState(null);
  const [submitting, setSubmitting] = useState(false);
  
  // Discount form state
  const [kategori, setKategori] = useState("transaction");

  const loadData = useCallback(async () => {
    setLoading(true);
    try {
      const [discountRes, taxRes, prodRes] = await Promise.all([
        api.get("/discount-rules"),
        api.get("/tax-rules"),
        api.get("/products?per_page=100") // ambil 100 produk pertama untuk dropdown
      ]);
      setDiscountRules(discountRes.discount_rules || []);
      setTaxRules(taxRes.tax_rules || []);
      setProducts(prodRes.products?.data || prodRes.products || []);
    } catch (err) {
      toast(err.message || "Gagal memuat aturan", "danger");
    } finally {
      setLoading(false);
    }
  }, [toast]);

  useEffect(() => { loadData(); }, [loadData]);

  const toggleDiscountActive = async (rule) => {
    try {
      await api.post(`/discount-rules/${rule.id}/toggle-active`);
      toast(rule.is_active ? "Aturan diskon dinonaktifkan" : "Aturan diskon diaktifkan");
      await loadData();
    } catch (err) {
      toast(err.message || "Gagal mengubah status diskon", "danger");
    }
  };

  const toggleTaxActive = async (rule) => {
    try {
      await api.post(`/tax-rules/${rule.id}/toggle-active`);
      if (!rule.is_active) {
        toast("Aturan pajak diaktifkan. Aturan pajak lain otomatis dinonaktifkan.");
      } else {
        toast("Aturan pajak dinonaktifkan");
      }
      await loadData();
    } catch (err) {
      toast(err.message || "Gagal mengubah status pajak", "danger");
    }
  };

  const openModal = (type, item = null) => {
    setModalType(type);
    setEditing(item);
    if (type === "discount") {
      setKategori(item?.kategori || "transaction");
    }
    setModalOpen(true);
  };

  const saveForm = async (e) => {
    e.preventDefault();
    setSubmitting(true);
    const fd = new FormData(e.currentTarget);
    const isTax = modalType === "tax";
    const endpoint = isTax ? "/tax-rules" : "/discount-rules";
    
    let payload = {};
    if (isTax) {
      payload = {
        nama: fd.get("nama"),
        persentase: Number(fd.get("persentase"))
      };
    } else {
      payload = {
        nama: fd.get("nama"),
        kategori: fd.get("kategori"),
        tipe: fd.get("tipe"),
        nilai: Number(fd.get("nilai")),
        product_id: fd.get("product_id") || null,
        min_qty: fd.get("min_qty") ? Number(fd.get("min_qty")) : 0,
        max_qty: fd.get("max_qty") ? Number(fd.get("max_qty")) : null,
        get_qty: fd.get("get_qty") ? Number(fd.get("get_qty")) : 0,
      };
    }

    try {
      if (editing) {
        await api.put(`${endpoint}/${editing.id}`, payload);
        toast(`Berhasil memperbarui aturan ${isTax ? "pajak" : "diskon"}`);
      } else {
        await api.post(endpoint, payload);
        toast(`Berhasil membuat aturan ${isTax ? "pajak" : "diskon"}`);
      }
      setModalOpen(false);
      setEditing(null);
      await loadData();
    } catch (err) {
      toast(err.message || "Gagal menyimpan data", "danger");
    } finally {
      setSubmitting(false);
    }
  };

  if (loading) return <div className="p-6 text-sm text-slate-500">Memuat pengaturan...</div>;

  return (
    <>
      <PageHeader
        title="Diskon & Pajak"
        subtitle="Kelola aturan diskon dan pajak penjualan"
      />

      <div className="mb-4 flex gap-4 border-b text-sm">
        <button 
          className={`pb-2 text-xs font-semibold ${activeTab === "discount" ? "border-b-2 border-orange text-orange" : "text-slate-500 hover:text-slate-700"}`}
          onClick={() => setActiveTab("discount")}
        >
          Diskon
        </button>
        <button 
          className={`pb-2 text-xs font-semibold ${activeTab === "tax" ? "border-b-2 border-orange text-orange" : "text-slate-500 hover:text-slate-700"}`}
          onClick={() => setActiveTab("tax")}
        >
          Pajak
        </button>
      </div>

      {activeTab === "discount" && (
        <div className="card overflow-hidden">
          <div className="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
              <h3 className="text-sm font-bold">Daftar Aturan Diskon</h3>
              <p className="mt-1 text-xs text-slate-500">Kelola diskon per item, tiering, promo BOGO, dan diskon transaksi.</p>
            </div>
            <button className="btn-primary" onClick={() => openModal("discount")}><Plus size={16} /> Buat Diskon Baru</button>
          </div>
          <div className="overflow-x-auto">
          <table className="w-full min-w-[600px]">
            <thead className="table-head">
              <tr>
                <th className="px-4 py-3">Nama Diskon</th>
                <th>Kategori</th>
                <th>Tipe</th>
                <th>Besaran / Nilai</th>
                <th>Status</th>
                <th className="pr-4 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody>
              {discountRules.map(d => (
                <tr key={d.id}>
                  <td className="table-cell font-semibold">
                    {d.nama}
                    {d.product_id && <div className="text-[10px] text-orange mt-1">Khusus Produk</div>}
                  </td>
                  <td className="table-cell uppercase text-xs">{d.kategori}</td>
                  <td className="table-cell capitalize">
                    <span className="flex items-center gap-1">
                      {d.tipe === "persentase" ? <Percent size={13} className="text-blue-500" /> : d.tipe === "harga_baru" ? <Tag size={13} className="text-purple-500" /> : <DollarSign size={13} className="text-emerald-500" />}
                      {d.tipe.replace('_', ' ')}
                    </span>
                  </td>
                  <td className="table-cell font-medium">
                    {d.tipe === "persentase" ? `${d.nilai}%` : formatIDR(d.nilai)}
                    {d.kategori === 'tiering' && <span className="block text-[10px] text-slate-500">Min. Beli: {d.min_qty}</span>}
                    {d.kategori === 'bogo' && <span className="block text-[10px] text-slate-500">Beli {d.min_qty} Gratis {d.get_qty}</span>}
                  </td>
                  <td className="table-cell"><Status value={d.is_active ? "Aktif" : "Nonaktif"} /></td>
                  <td className="table-cell text-right">
                    <button className="mr-2 rounded-md border p-2 hover:bg-slate-50" onClick={() => openModal("discount", d)}><Edit2 size={14} /></button>
                    <button 
                      className={`rounded-md border p-2 ${d.is_active ? "text-red-500 hover:bg-red-50" : "text-emerald-600 hover:bg-emerald-50"}`}
                      onClick={() => toggleDiscountActive(d)}
                      title={d.is_active ? "Nonaktifkan" : "Aktifkan"}
                    >
                      {d.is_active ? <Archive size={14} /> : <Check size={14} />}
                    </button>
                  </td>
                </tr>
              ))}
              {discountRules.length === 0 && <tr><td colSpan={6} className="table-cell text-center text-slate-400">Tidak ada aturan diskon</td></tr>}
            </tbody>
          </table>
          </div>
        </div>
      )}

      {activeTab === "tax" && (
        <div className="card overflow-hidden">
          <div className="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
              <h3 className="text-sm font-bold">Daftar Aturan Pajak</h3>
              <p className="mt-1 text-xs text-slate-500">Hanya satu pajak yang bisa aktif sekaligus. Mengaktifkan satu akan mematikan yang lain.</p>
            </div>
            <button className="btn-primary" onClick={() => openModal("tax")}><Plus size={16} /> Buat Pajak Baru</button>
          </div>
          <div className="overflow-x-auto">
          <table className="w-full min-w-[500px]">
            <thead className="table-head">
              <tr>
                <th className="px-4 py-3">Nama Pajak</th>
                <th>Persentase</th>
                <th>Status</th>
                <th className="pr-4 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody>
              {taxRules.map(t => (
                <tr key={t.id} className={t.is_active ? "bg-orange/5" : ""}>
                  <td className="table-cell font-semibold">{t.nama}</td>
                  <td className="table-cell font-medium">{t.persentase}%</td>
                  <td className="table-cell"><Status value={t.is_active ? "Aktif" : "Nonaktif"} /></td>
                  <td className="table-cell text-right">
                    <button className="mr-2 rounded-md border p-2 hover:bg-slate-50" onClick={() => openModal("tax", t)}><Edit2 size={14} /></button>
                    <button 
                      className={`rounded-md border p-2 ${t.is_active ? "text-red-500 hover:bg-red-50" : "text-emerald-600 hover:bg-emerald-50"}`}
                      onClick={() => toggleTaxActive(t)}
                      title={t.is_active ? "Nonaktifkan" : "Aktifkan (Jadikan default)"}
                    >
                      {t.is_active ? <Archive size={14} /> : <Check size={14} />}
                    </button>
                  </td>
                </tr>
              ))}
              {taxRules.length === 0 && <tr><td colSpan={4} className="table-cell text-center text-slate-400">Tidak ada aturan pajak</td></tr>}
            </tbody>
          </table>
          </div>
        </div>
      )}

      <Modal open={modalOpen} title={editing ? `Edit Aturan ${modalType === "tax" ? "Pajak" : "Diskon"}` : `Buat Aturan ${modalType === "tax" ? "Pajak" : "Diskon"} Baru`} onClose={() => { setModalOpen(false); setEditing(null); }}>
        <form className="space-y-4" onSubmit={saveForm}>
          <div>
            <label className="label">Nama Aturan</label>
            <input name="nama" required className="input" defaultValue={editing?.nama} placeholder={modalType === "tax" ? "PPN 11%" : "Promo Akhir Tahun"} />
          </div>

          {modalType === "discount" && (
            <>
              <div>
                <label className="label">Kategori Diskon</label>
                <select name="kategori" value={kategori} onChange={(e) => setKategori(e.target.value)} className="input">
                  <option value="transaction">Diskon Transaksi (Global / Member)</option>
                  <option value="item">Diskon Per Item (dengan limit)</option>
                  <option value="tiering">Harga Grosir / Tiering</option>
                  <option value="bogo">Buy X Get Y (BOGO)</option>
                </select>
              </div>

              {kategori !== "transaction" && (
                <div>
                  <label className="label">Pilih Produk</label>
                  <select name="product_id" required className="input" defaultValue={editing?.product_id || ""}>
                    <option value="" disabled>Pilih Produk...</option>
                    {products.map(p => (
                      <option key={p.id} value={p.id}>{p.nama} (Rp {p.harga})</option>
                    ))}
                  </select>
                </div>
              )}

              <div>
                <label className="label">Tipe Diskon</label>
                <select name="tipe" required className="input" defaultValue={editing?.tipe ?? "persentase"}>
                  <option value="persentase">Persentase (%)</option>
                  <option value="nominal">Potongan Nominal (Rp)</option>
                  {kategori === "tiering" && <option value="harga_baru">Harga Baru / Fixed (Rp)</option>}
                </select>
              </div>
              
              <div>
                <label className="label">Besaran / Nilai</label>
                <input name="nilai" type="number" step="0.01" min="0" required className="input" defaultValue={editing?.nilai} />
                <p className="mt-1 text-[11px] text-slate-500">
                  Untuk persentase isikan angka % (misal 50). Untuk nominal / harga baru isikan rupiah (misal 5000).
                </p>
              </div>

              {kategori === "item" && (
                <div>
                  <label className="label">Limit Maksimum (Opsional)</label>
                  <input name="max_qty" type="number" min="1" className="input" defaultValue={editing?.max_qty || ""} placeholder="Misal: 5 (maks 5 pcs pertama yang didiskon)" />
                </div>
              )}

              {(kategori === "tiering" || kategori === "bogo") && (
                <div className="flex flex-col gap-3 sm:flex-row sm:gap-4">
                  <div className="flex-1">
                    <label className="label">Minimal Beli (Qty)</label>
                    <input name="min_qty" type="number" min="1" required className="input" defaultValue={editing?.min_qty || ""} />
                  </div>
                  {kategori === "tiering" && (
                    <div className="flex-1">
                      <label className="label">Maksimal Beli (Opsional)</label>
                      <input name="max_qty" type="number" min="1" className="input" defaultValue={editing?.max_qty || ""} placeholder="Tak terbatas" />
                    </div>
                  )}
                  {kategori === "bogo" && (
                    <div className="flex-1">
                      <label className="label">Mendapatkan (Qty)</label>
                      <input name="get_qty" type="number" min="1" required className="input" defaultValue={editing?.get_qty || ""} />
                    </div>
                  )}
                </div>
              )}
            </>
          )}

          {modalType === "tax" && (
            <div>
              <label className="label">Besaran / Nilai (%)</label>
              <input name="persentase" type="number" step="0.01" min="0" required className="input" defaultValue={editing?.persentase || ""} />
            </div>
          )}

          <div className="flex justify-end gap-2 pt-2">
            <button type="button" className="btn-secondary" onClick={() => setModalOpen(false)}>Batal</button>
            <button className="btn-primary" disabled={submitting}>{submitting ? "Menyimpan..." : "Simpan Aturan"}</button>
          </div>
        </form>
      </Modal>
    </>
  );
}
