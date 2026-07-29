import {
  BarChart3, Boxes, Clock3, LayoutDashboard, ReceiptText, ShieldCheck, ShoppingCart, Store, UserCog, Activity, Settings,
} from "lucide-react";

export const menuByRole = {
  Admin: [
    ["Dashboard", "/dashboard", LayoutDashboard],
    ["Outlet", "/outlet", Store], 
    ["Pengguna & Role", "/pengguna-role", UserCog],
    ["Shift", "/shift", Clock3], 
    ["Transaksi", "/transaksi", ReceiptText], 
    ["Laporan", "/laporan", BarChart3],
    ["Inventaris", "/inventaris", Boxes], 
    ["Diskon & Pajak", "/pengaturan", Settings],
    ["Audit Log", "/audit-log", ShieldCheck],
    ["Observability", "/observability", Activity],
  ],
  Kasir: [["Transaksi", "/transaksi/kasir", ShoppingCart], ["Shift", "/shift", Clock3]],
  Supervisor: [
    ["Shift", "/shift", Clock3],
    ["Transaksi", "/transaksi", ReceiptText],
    ["Inventaris", "/inventaris", Boxes],
    ["Audit Log", "/audit-log", ShieldCheck],
  ],
  "Operator Inventaris": [["Inventaris", "/inventaris", Boxes]],
};