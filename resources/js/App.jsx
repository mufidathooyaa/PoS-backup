import React, { Suspense, lazy } from "react";
import { Navigate, Route, Routes } from "react-router-dom";
import { AuthProvider, useAuth } from "./context/AuthContext";
import { ToastProvider } from "./context/ToastContext";
import { roleHome } from "./config/permissions";
import { ProtectedRoute } from "./components/ProtectedRoute";
import { AppShell } from "./components/layout/AppShell";
import { Login } from "./components/layout/Login";
import { Register } from "./components/layout/Register";
import { Unauthorized } from "./components/layout/Unauthorized";
const Dashboard = lazy(() => import("./features/dashboard/Dashboard").then(m => ({ default: m.Dashboard })));
const UsersPage = lazy(() => import("./features/users/UsersPage").then(m => ({ default: m.UsersPage })));
const OutletsPage = lazy(() => import("./features/outlets/OutletsPage").then(m => ({ default: m.OutletsPage })));
const ShiftPage = lazy(() => import("./features/shift/ShiftPage").then(m => ({ default: m.ShiftPage })));
const TransactionsPage = lazy(() => import("./features/transactions/TransactionsPage").then(m => ({ default: m.TransactionsPage })));
const CashierPage = lazy(() => import("./features/cashier/CashierPage").then(m => ({ default: m.CashierPage })));
const ReportsPage = lazy(() => import("./features/reports/ReportsPage").then(m => ({ default: m.ReportsPage })));
const InventoryPage = lazy(() => import("./features/inventory/InventoryPage").then(m => ({ default: m.InventoryPage })));
const AuditLogPage = lazy(() => import("./features/audit/AuditLogPage").then(m => ({ default: m.AuditLogPage })));
const ObservabilityPage = lazy(() => import("./features/observability/ObservabilityPage").then(m => ({ default: m.ObservabilityPage })));
const SettingsPage = lazy(() => import("./features/settings/SettingsPage").then(m => ({ default: m.SettingsPage })));

export default function App() {
  return <AuthProvider><ToastProvider><Routes>
    <Route path="/login" element={<Login/>}/>
    <Route path="/register" element={<Register/>}/>
    <Route element={<ProtectedRoute><AppShell/></ProtectedRoute>}>
      <Route path="/dashboard" element={<ProtectedRoute allowed={["Admin"]}><Dashboard/></ProtectedRoute>}/>
      <Route path="/outlet" element={<ProtectedRoute allowed={["Admin"]}><OutletsPage/></ProtectedRoute>}/>
      <Route path="/pengguna-role" element={<ProtectedRoute allowed={["Admin"]}><UsersPage/></ProtectedRoute>}/>
      <Route path="/shift" element={<ProtectedRoute allowed={["Admin","Supervisor","Kasir"]}><ShiftPage/></ProtectedRoute>}/>
      <Route path="/transaksi" element={<ProtectedRoute allowed={["Admin","Supervisor","Kasir"]}><TransactionsPage/></ProtectedRoute>}/>
      <Route path="/transaksi/kasir" element={<ProtectedRoute allowed={["Admin","Kasir"]}><CashierPage/></ProtectedRoute>}/>
      <Route path="/laporan" element={<ProtectedRoute allowed={["Admin"]}><ReportsPage/></ProtectedRoute>}/>
      <Route path="/inventaris" element={<ProtectedRoute allowed={["Admin","Supervisor","Operator Inventaris"]}><InventoryPage/></ProtectedRoute>}/>
      <Route path="/audit-log" element={<ProtectedRoute allowed={["Admin","Supervisor"]}><AuditLogPage/></ProtectedRoute>}/>
      <Route path="/observability" element={<ProtectedRoute allowed={["Admin"]}><ObservabilityPage/></ProtectedRoute>}/>
      <Route path="/pengaturan" element={<ProtectedRoute allowed={["Admin"]}><SettingsPage/></ProtectedRoute>}/>
      <Route path="/unauthorized" element={<Unauthorized/>}/>
      <Route index element={<NavigateToHome/>}/>
      <Route path="*" element={<Navigate to="/unauthorized" replace/>}/>
    </Route>
    <Route path="*" element={<Navigate to="/login" replace/>}/>
  </Routes></ToastProvider></AuthProvider>;
}

function NavigateToHome(){const {user}=useAuth();return <Navigate to={roleHome(user.role)} replace/>}