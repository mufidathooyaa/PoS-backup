import React, { createContext, useContext, useState, useEffect } from "react";
import { api, ApiError } from "../lib/apiClient";

export const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(() => {
    try {
      return JSON.parse(localStorage.getItem("pos_user"));
    } catch {
      return null;
    }
  });
  const [loading, setLoading] = useState(false);

  const [activeOutlet, setActiveOutletState] = useState(() => {
    try {
      return JSON.parse(localStorage.getItem("pos_active_outlet"));
    } catch {
      return null;
    }
  });

  // TANGKAP SINYAL 401 DARI apiClient.js
  useEffect(() => {
    const handleUnauthorized = () => {
      // Bersihkan semuanya secara tuntas
      localStorage.removeItem("pos_token");
      localStorage.removeItem("pos_user");
      localStorage.removeItem("pos_active_outlet");
      
      // Update state React ke null. 
      // Karena state berubah, ProtectedRoute otomatis akan langsung menendang user ke halaman /login tanpa reload browser!
      setUser(null);
    };

    window.addEventListener("auth:unauthorized", handleUnauthorized);
    return () => window.removeEventListener("auth:unauthorized", handleUnauthorized);
  }, []);

  const setActiveOutlet = (outlet) => {
    localStorage.setItem("pos_active_outlet", JSON.stringify(outlet));
    setActiveOutletState(outlet);
  };

  const applySession = (data) => {
    const safeUser = {
      id: data.user.id,
      name: data.user.nama,
      username: data.user.username,
      role: data.user.role,
      outlet_id: data.user.outlet_id,
      outlet_nama: data.user.outlet_nama,
    };

    localStorage.setItem("pos_token", data.token);
    localStorage.setItem("pos_user", JSON.stringify(safeUser));
    setActiveOutlet({ id: safeUser.outlet_id, nama: safeUser.outlet_nama });
    setUser(safeUser);
    return safeUser;
  };

  const login = async (loginInput, password) => {
    setLoading(true);
    try {
      const data = await api.post("/login", { login: loginInput, password });
      return applySession(data);
    } catch (err) {
      if (err instanceof ApiError) throw err;
      throw new ApiError("Tidak bisa terhubung ke server", 0, null);
    } finally {
      setLoading(false);
    }
  };

  const register = async (payload) => {
    setLoading(true);
    try {
      const data = await api.post("/register", payload);
      return applySession(data);
    } catch (err) {
      if (err instanceof ApiError) throw err;
      throw new ApiError("Tidak bisa terhubung ke server", 0, null);
    } finally {
      setLoading(false);
    }
  };

  const logout = async () => {
    try {
      await api.post("/logout");
    } catch {
      // abaikan error logout — tetap bersihkan sesi lokal walau request gagal
    }
    localStorage.removeItem("pos_token");
    localStorage.removeItem("pos_user");
    localStorage.removeItem("pos_active_outlet");
    setUser(null);
  };

  return (
    <AuthContext.Provider value={{ user, login, register, logout, loading, activeOutlet, setActiveOutlet }}>
      {children}
    </AuthContext.Provider>
  );
}

export const useAuth = () => useContext(AuthContext);