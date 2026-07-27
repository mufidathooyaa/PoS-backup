import React, { useState } from "react";
import { Link, Navigate, useNavigate } from "react-router-dom";
import { ArrowRight } from "lucide-react";
import { useAuth } from "../../context/AuthContext";
import { roleHome } from "../../config/permissions";
import { PasswordInput } from "../ui/PasswordInput";

export function Register() {
  const { user, register } = useAuth();
  const navigate = useNavigate();
  const [form, setForm] = useState({
    nama_toko: "",
    kode_toko: "",
    alamat_toko: "",
    nama_pemilik: "",
    username: "",
    email: "",
    password: "",
    password_confirmation: "",
  });
  const [error, setError] = useState("");
  const [submitting, setSubmitting] = useState(false);

  if (user) return <Navigate to={roleHome(user.role)} replace />;

  const update = (field) => (e) => {
    setForm((f) => ({ ...f, [field]: e.target.value }));
    setError("");
  };

  const submit = async (e) => {
    e.preventDefault();
    if (form.password !== form.password_confirmation) {
      setError("Konfirmasi password tidak cocok");
      return;
    }
    setSubmitting(true);
    setError("");
    try {
      const found = await register(form);
      navigate(roleHome(found.role), { replace: true });
    } catch (err) {
      const firstFieldError = err.data?.errors ? Object.values(err.data.errors)[0]?.[0] : null;
      setError(firstFieldError || err.message || "Gagal mendaftarkan toko.");
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <main className="flex min-h-screen bg-slate-100">
      <section className="hidden w-[46%] flex-col justify-between overflow-hidden bg-navy p-12 text-white lg:flex">
        <div className="flex items-center gap-3 text-lg font-bold"><span className="grid h-9 w-9 place-items-center rounded-lg bg-orange">▣</span> POS Kasir</div>
        <div className="max-w-md">
          <p className="mb-4 text-xs font-semibold uppercase tracking-[.25em] text-orange-400">Mulai dalam hitungan menit</p>
          <h1 className="text-4xl font-bold leading-tight">Daftarkan toko Anda,<br />langsung siap jualan.</h1>
          <p className="mt-5 text-sm leading-6 text-slate-300">Tidak perlu setup manual — outlet dan akun pemilik Anda otomatis dibuat begitu formulir ini dikirim.</p>
        </div>
        <p className="text-xs text-slate-500">© 2026 POS Kasir</p>
      </section>
      <section className="flex flex-1 items-center justify-center p-6">
        <div className="w-full max-w-md">
          <div className="mb-7 lg:hidden"><span className="font-bold text-navy">▣ POS Kasir</span></div>
          <div className="card p-7">
            <h2 className="text-2xl font-bold">Daftarkan Toko Baru</h2>
            <p className="mt-2 text-sm text-slate-500">Anda akan menjadi Admin/pemilik untuk toko ini.</p>
            <form className="mt-6 space-y-4" onSubmit={submit}>
              <div>
                <label className="label">Nama Toko</label>
                <input className="input" placeholder="mis. Toko Berkah Jaya" value={form.nama_toko} onChange={update("nama_toko")} required />
              </div>
              <div className="grid grid-cols-2 gap-3">
                <div>
                  <label className="label">Kode Toko</label>
                  <input className="input uppercase" placeholder="mis. TBJ1" maxLength={10} value={form.kode_toko} onChange={update("kode_toko")} required />
                </div>
                <div>
                  <label className="label">Nama Anda (Pemilik)</label>
                  <input className="input" placeholder="Nama lengkap" value={form.nama_pemilik} onChange={update("nama_pemilik")} required />
                </div>
              </div>
              <div>
                <label className="label">Alamat Toko (opsional)</label>
                <textarea className="input" rows={2} value={form.alamat_toko} onChange={update("alamat_toko")} />
              </div>
              <div className="grid grid-cols-2 gap-3">
                <div>
                  <label className="label">Username</label>
                  <input className="input" value={form.username} onChange={update("username")} required />
                </div>
                <div>
                  <label className="label">Email</label>
                  <input className="input" type="email" value={form.email} onChange={update("email")} required />
                </div>
              </div>
              <div className="grid grid-cols-2 gap-3">
                <div>
                  <label className="label">Password</label>
                  <PasswordInput value={form.password} onChange={update("password")} required minLength={6} />
                </div>
                <div>
                  <label className="label">Konfirmasi Password</label>
                  <PasswordInput value={form.password_confirmation} onChange={update("password_confirmation")} required minLength={6} />
                </div>
              </div>
              {error && <div className="rounded-lg bg-red-50 px-3 py-2 text-xs font-semibold text-red-600">{error}</div>}
              <button className="btn-primary w-full" disabled={submitting}>
                {submitting ? "Mendaftarkan toko..." : <>Daftar & Buat Toko <ArrowRight size={16} /></>}
              </button>
            </form>
          </div>
          <p className="mt-4 text-center text-xs text-slate-500">
            Sudah punya akun? <Link to="/login" className="font-semibold text-navy hover:underline">Masuk di sini</Link>
          </p>
        </div>
      </section>
    </main>
  );
}