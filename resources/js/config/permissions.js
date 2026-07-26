export const roleHome = (role) =>
  role === "Admin" ? "/dashboard" : role === "Kasir" ? "/transaksi/kasir" : role === "Supervisor" ? "/shift" : "/inventaris";

export const permissions = {
  Admin: ["*"],
  Supervisor: ["/shift", "/transaksi", "/inventaris", "/audit-log"],
  Kasir: ["/transaksi", "/transaksi/kasir", "/shift"],
  "Operator Inventaris": ["/inventaris"],
};