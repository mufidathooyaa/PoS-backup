import React, { useEffect, useState, useCallback } from "react";
import { Archive, Boxes, Check, ClipboardCheck, Pencil, Plus, Search, ShieldCheck, ShoppingCart, UserX } from "lucide-react";
import { PageHeader } from "../../components/ui/PageHeader";
import { Status } from "../../components/ui/Status";
import { Modal } from "../../components/ui/Modal";
import { PasswordInput } from "../../components/ui/PasswordInput";
import { useAuth } from "../../context/AuthContext";
import { useToast } from "../../context/ToastContext";
import { api } from "../../lib/apiClient";

const ROLE_INFO = {
  Admin: { desc: "Akses penuh, approval, konfigurasi", icon: ShieldCheck, color: "bg-blue-50 text-blue-600" },
  Kasir: { desc: "Transaksi kasir dan shift sendiri", icon: ShoppingCart, color: "bg-orange-50 text-orange" },
  "Operator Inventaris": { desc: "Operasional stok dan pengajuan", icon: Boxes, color: "bg-emerald-50 text-emerald-600" },
  Supervisor: { desc: "Tinjau transaksi, stok, dan laporan", icon: ClipboardCheck, color: "bg-cyan-50 text-cyan-600" },
};

export function UsersPage() {
  const { user: currentUser } = useAuth();
  const toast = useToast();

  const [users, setUsers] = useState([]);
  const [roles, setRoles] = useState([]);
  const [outlets, setOutlets] = useState([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState("");
  const [modal, setModal] = useState(false);
  const [editing, setEditing] = useState(null);
  const [submitting, setSubmitting] = useState(false);
  const [anonymizeTarget, setAnonymizeTarget] = useState(null);
  const [anonymizeSubmitting, setAnonymizeSubmitting] = useState(false);
  const [showInactive, setShowInactive] = useState(false);

  const loadData = useCallback(async () => {
    setLoading(true);
    try {
      const [usersRes, rolesRes, outletsRes] = await Promise.all([
        api.get("/users"), api.get("/roles"), api.get("/outlets"),
      ]);
      setUsers(usersRes.users);
      setRoles(rolesRes.roles);
      setOutlets(outletsRes.outlets);
    } catch (err) {
      toast(err.message || "Gagal memuat data pengguna", "danger");
    } finally {
      setLoading(false);
    }
  }, [toast]);

  useEffect(() => { loadData(); }, [loadData]);

  const filteredUsers = users.filter((u) => {
    if (!showInactive && (!u.is_active || u.anonymized_at)) return false;
    if (!search) return true;
    const q = search.toLowerCase();
    return u.nama.toLowerCase().includes(q) || u.email.toLowerCase().includes(q) || u.username.toLowerCase().includes(q);
  });

  const save = async (e) => {
    e.preventDefault();
    setSubmitting(true);
    const fd = new FormData(e.currentTarget);
    const payload = {
      nama: fd.get("nama"),
      username: fd.get("username"),
      email: fd.get("email"),
      role_id: Number(fd.get("role_id")),
      outlet_id: fd.get("outlet_id"),
    };
    const password = fd.get("password");
    if (password) payload.password = password;

    try {
      if (editing) {
        await api.put(`/users/${editing.id}`, payload);
        toast("Data pengguna diperbarui");
      } else {
        if (!password) { toast("Password wajib diisi untuk pengguna baru", "danger"); setSubmitting(false); return; }
        await api.post("/users", payload);
        toast("Pengguna baru ditambahkan");
      }
      setModal(false);
      setEditing(null);
      await loadData();
    } catch (err) {
      toast(err.message || "Gagal menyimpan pengguna", "danger");
    } finally {
      setSubmitting(false);
    }
  };

  const toggleActive = async (u) => {
    try {
      await api.post(`/users/${u.id}/toggle-active`);
      toast(u.is_active ? "Pengguna dinonaktifkan" : "Pengguna diaktifkan");
      await loadData();
    } catch (err) {
      toast(err.message || "Gagal mengubah status pengguna", "danger");
    }
  };

  const handleAnonymize = async () => {
    if (!anonymizeTarget) return;
    setAnonymizeSubmitting(true);
    try {
      await api.post(`/users/${anonymizeTarget.id}/anonymize`);
      toast("Data pribadi pengguna berhasil dianonimkan");
      setAnonymizeTarget(null);
      await loadData();
    } catch (err) {
      toast(err.message || "Gagal menganonimkan pengguna", "danger");
    } finally {
      setAnonymizeSubmitting(false);
    }
  };

  if (loading) return <div className="p-6 text-sm text-slate-500">Memuat pengguna...</div>;

  return (
    <>
      <PageHeader
        title="Pengguna & Role"
        subtitle="Kelola akun dan izin akses sistem"
        actions={<button className="btn-primary" onClick={() => { setEditing(null); setModal(true); }}><Plus size={16} /> Tambah User</button>}
      />

      <div className="mb-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        {Object.entries(ROLE_INFO).map(([role, { desc, icon: Icon, color }]) => (
          <div className="card flex items-center gap-3 p-4" key={role}>
            <span className={`grid h-10 w-10 place-items-center rounded-lg ${color}`}><Icon size={18} /></span>
            <div><div className="text-sm font-bold">{role}</div><div className="mt-0.5 text-[11px] text-slate-500">{desc}</div></div>
          </div>
        ))}
      </div>

      <div className="card overflow-hidden">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between p-4 gap-3">
          <div><h3 className="text-sm font-bold">Daftar Pengguna</h3><p className="mt-1 text-xs text-slate-500">{filteredUsers.length} akun ditampilkan</p></div>
          <div className="flex flex-col sm:flex-row sm:items-center gap-3 w-full sm:w-auto">
            <label className="flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
              <input type="checkbox" className="rounded border-slate-300 text-orange focus:ring-orange/20" checked={showInactive} onChange={(e) => setShowInactive(e.target.checked)} />
              Tampilkan nonaktif/anonim
            </label>
            <div className="relative w-full sm:w-64">
              <Search size={14} className="absolute left-3 top-2.5 text-slate-400" />
              <input className="input pl-8 w-full" placeholder="Cari pengguna..." value={search} onChange={(e) => setSearch(e.target.value)} />
            </div>
          </div>
        </div>
        <div className="overflow-x-auto">
        <table className="w-full min-w-[600px]">
          <thead className="table-head"><tr><th className="px-4 py-3">Pengguna</th><th>Role</th><th>Outlet</th><th>Status</th><th className="pr-4 text-right">Aksi</th></tr></thead>
          <tbody>
            {filteredUsers.map((u) => (
              <tr key={u.id}>
                <td className="table-cell">
                  <div className="font-semibold">
                    {u.nama}
                    {u.id === currentUser.id && <span className="ml-1 text-[10px] text-slate-400">(Anda)</span>}
                    {u.anonymized_at && <span className="ml-1 rounded bg-red-100 px-1.5 py-0.5 text-[10px] font-medium text-red-600">Dianonimkan</span>}
                  </div>
                  <div className="text-[11px] text-slate-500">{u.email} • {u.username}</div>
                </td>
                <td className="table-cell">{u.role?.nama_peran}</td>
                <td className="table-cell">{u.outlet?.nama ?? "-"}</td>
                <td className="table-cell"><Status value={u.is_active ? "Aktif" : "Nonaktif"} /></td>
                <td className="table-cell text-right">
                  <button
                    className="mr-2 rounded-md border p-2 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-30"
                    onClick={() => { setEditing(u); setModal(true); }}
                    disabled={!!u.anonymized_at}
                    aria-label={`Edit pengguna ${u.nama}`}
                  >
                    <Pencil size={14} />
                  </button>
                  <button
                    className={`mr-2 rounded-md border p-2 ${u.is_active ? "text-red-500" : "text-emerald-600"} ${u.id === currentUser.id || !!u.anonymized_at ? "cursor-not-allowed opacity-30" : ""}`}
                    disabled={u.id === currentUser.id || !!u.anonymized_at}
                    onClick={() => toggleActive(u)}
                    aria-label={u.is_active ? `Nonaktifkan pengguna ${u.nama}` : `Aktifkan pengguna ${u.nama}`}
                  >
                    {u.is_active ? <Archive size={14} /> : <Check size={14} />}
                  </button>
                  {/* Tombol anonimkan — hanya untuk non-Admin dan bukan diri sendiri */}
                  {u.role?.nama_peran !== "Admin" && u.id !== currentUser.id && (
                    <button
                      className={`rounded-md border p-2 text-slate-400 hover:border-red-300 hover:text-red-500 ${u.anonymized_at ? "cursor-not-allowed opacity-30" : ""}`}
                      disabled={!!u.anonymized_at}
                      onClick={() => setAnonymizeTarget(u)}
                      aria-label={`Anonimkan data pengguna ${u.nama}`}
                      title="Anonimkan data pribadi"
                    >
                      <UserX size={14} />
                    </button>
                  )}
                </td>
              </tr>
            ))}
            {filteredUsers.length === 0 && <tr><td colSpan={5} className="table-cell text-center text-slate-400">Tidak ada pengguna ditemukan</td></tr>}
          </tbody>
        </table>
        </div>
      </div>

      <Modal open={modal} title={editing ? "Edit Pengguna" : "Tambah Pengguna"} onClose={() => { setModal(false); setEditing(null); }}>
        <form className="space-y-4" onSubmit={save}>
          <div><label className="label">Nama lengkap</label><input name="nama" required className="input" defaultValue={editing?.nama} /></div>
          <div><label className="label">Username</label><input name="username" required className="input" defaultValue={editing?.username} /></div>
          <div><label className="label">Email</label><input name="email" required type="email" className="input" defaultValue={editing?.email} /></div>
          <div>
            <label className="label">{editing ? "Password baru (kosongkan jika tidak diubah)" : "Password"}</label>
            <PasswordInput name="password" placeholder={editing ? "••••••••" : ""} />
          </div>
          <div>
            <label className="label">Role</label>
            <select name="role_id" required className="input" defaultValue={editing?.role_id}>
              {roles.map((r) => <option key={r.id} value={r.id}>{r.nama_peran}</option>)}
            </select>
          </div>
          <div>
            <select
              name="outlet_id"
              required
              className="input"
              defaultValue={editing?.outlet_id ?? currentUser.outlet_id}
              disabled={editing?.id === currentUser.id}
            >
              {outlets.map((o) => <option key={o.id} value={o.id}>{o.nama}</option>)}
            </select>
            {editing?.id === currentUser.id && (
              <p className="mt-1 text-[11px] text-slate-400">Anda tidak dapat memindahkan outlet akun sendiri</p>
            )}
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <button type="button" className="btn-secondary" onClick={() => setModal(false)}>Batal</button>
            <button className="btn-primary" disabled={submitting}>{submitting ? "Menyimpan..." : "Simpan Pengguna"}</button>
          </div>
        </form>
      </Modal>

      {/* Modal konfirmasi anonimisasi */}
      <Modal open={!!anonymizeTarget} title="Anonimkan Data Pengguna" onClose={() => setAnonymizeTarget(null)}>
        <div className="space-y-4">
          <div className="rounded-lg border border-red-200 bg-red-50 p-4">
            <p className="text-sm font-semibold text-red-700">⚠️ Tindakan ini tidak dapat dibatalkan</p>
            <p className="mt-1 text-sm text-red-600">
              Data pribadi <strong>{anonymizeTarget?.nama}</strong> (nama, email, username, password) akan diganti dengan nilai anonim.
              Riwayat transaksi dan shift tetap tersimpan.
            </p>
          </div>
          <p className="text-sm text-slate-600">
            Gunakan fitur ini untuk memenuhi permintaan penghapusan data sesuai kebijakan privasi.
            Akun akan otomatis dinonaktifkan dan semua sesi login dicabut.
          </p>
          <div className="flex justify-end gap-2 pt-2">
            <button className="btn-secondary" onClick={() => setAnonymizeTarget(null)}>Batal</button>
            <button
              className="rounded-md bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 disabled:opacity-50"
              disabled={anonymizeSubmitting}
              onClick={handleAnonymize}
            >
              {anonymizeSubmitting ? "Memproses..." : "Ya, Anonimkan"}
            </button>
          </div>
        </div>
      </Modal>
    </>
  );
}