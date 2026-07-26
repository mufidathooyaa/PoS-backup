import React, { useState } from "react";
import { PageHeader } from "../../components/ui/PageHeader";
import { useAuth } from "../../context/AuthContext";
import { InventorySummary } from "./InventorySummary";
import { ProductsTab } from "./ProductsTab";
import { CategoriesTab } from "./CategoriesTab";
import { StockReceipt } from "./StockReceipt";
import { StockAdjustment } from "./StockAdjustment";
import { StockMovements } from "./StockMovements";
import { LowStock } from "./LowStock";
import { StockOpname } from "./StockOpname";
import { useLocation } from "react-router-dom";

export function InventoryPage() {
  const { user } = useAuth();
  const isAdmin = user.role === "Admin";

  const tabsByRole = {
    Admin: ["Ringkasan", "Produk", "Kategori", "Penerimaan Stok", "Penyesuaian Stok", "Stock Opname", "Stok Rendah", "Pergerakan Stok"],
    "Operator Inventaris": ["Ringkasan", "Penerimaan Stok", "Penyesuaian Stok", "Stock Opname", "Stok Rendah", "Pergerakan Stok"],
    // Supervisor (PRD 2.1): cuma "menyetujui tindakan terlindungi" — hanya perlu approve/reject penyesuaian stok
    Supervisor: ["Penyesuaian Stok"],
  };
  const tabs = tabsByRole[user.role] ?? [];

  const location = useLocation();
  const [tab, setTab] = useState(location.state?.tab && tabs.includes(location.state.tab) ? location.state.tab : tabs[0]);

  return (
    <>
      <PageHeader title="Inventaris" subtitle={isAdmin ? "Kelola produk, kategori, dan pergerakan stok" : "Operasional stok outlet"} />
      <div className="mb-3 flex overflow-x-auto border-b">
        {tabs.map((t) => (
          <button key={t} onClick={() => setTab(t)} className={`whitespace-nowrap border-b-2 px-3 py-2.5 text-xs font-semibold ${tab === t ? "border-orange text-orange" : "border-transparent text-slate-500 hover:text-slate-800"}`}>
            {t}
          </button>
        ))}
      </div>
      {tab === "Ringkasan" && <InventorySummary />}
      {tab === "Produk" && <ProductsTab />}
      {tab === "Kategori" && <CategoriesTab />}
      {tab === "Penerimaan Stok" && <StockReceipt />}
      {tab === "Penyesuaian Stok" && <StockAdjustment />}
      {tab === "Stock Opname" && <StockOpname />}
      {tab === "Stok Rendah" && <LowStock />}
      {tab === "Pergerakan Stok" && <StockMovements />}
    </>
  );
}