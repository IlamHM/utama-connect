import React, { createContext, useState, useCallback, useEffect } from 'react';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { apiFetch, setUnauthorizedHandler } from './utils/api';

export const AuthContext = createContext();

// AsyncStorage keys: sesi bertahan antar restart aplikasi
const STORAGE_KEY = '@auth_token';
const PROFILE_PICTURE_KEY = '@auth_profile_picture';
const ROLES_KEY = '@auth_roles_id';
const USER_ID_KEY = '@auth_user_id';

// roles_id dari API. "user" biasa (4) hanya dapat Feeds; mahasiswa/dosen/admin juga dapat Forum.
export const ROLE_USER = 4;

export const AuthProvider = ({ children }) => {
  const [token, setToken] = useState(null);
  const [profilePicture, setProfilePicture] = useState(null);
  const [rolesId, setRolesId] = useState(null);
  // Id user login: penentu tombol edit/hapus pada post/balasan
  const [userId, setUserId] = useState(null);
  const [restoring, setRestoring] = useState(true);

  // Pulihkan sesi tersimpan saat app dinyalakan (splash -> langsung masuk)
  useEffect(() => {
    (async () => {
      try {
        const [savedToken, savedPicture, savedRoles, savedUserId] = await Promise.all([
          AsyncStorage.getItem(STORAGE_KEY),
          AsyncStorage.getItem(PROFILE_PICTURE_KEY),
          AsyncStorage.getItem(ROLES_KEY),
          AsyncStorage.getItem(USER_ID_KEY),
        ]);
        if (savedToken) {
          setToken(savedToken);
          setProfilePicture(savedPicture || null);
          setRolesId(savedRoles ? Number(savedRoles) : null);
          setUserId(savedUserId ? Number(savedUserId) : null);
        }
      } catch (e) {
        console.error('Failed to restore session', e);
      } finally {
        setRestoring(false);
      }
    })();
  }, []);

  const login = (newToken) => {
    setToken(newToken);
    AsyncStorage.setItem(STORAGE_KEY, newToken).catch(() => {});
  };

  const clearSession = useCallback(async () => {
    setToken(null);
    setProfilePicture(null);
    setRolesId(null);
    setUserId(null);
    await AsyncStorage.multiRemove([STORAGE_KEY, PROFILE_PICTURE_KEY, ROLES_KEY, USER_ID_KEY]).catch(() => {});
  }, []);

  useEffect(() => {
    setUnauthorizedHandler(clearSession);
    return () => setUnauthorizedHandler(null);
  }, [clearSession]);

  const logout = async () => {
    const currentToken = token;
    // Cleanup lokal tetap harus jalan walau offline/token kedaluwarsa
    try {
      if (currentToken) {
        await apiFetch('/api/logout', { token: currentToken, method: 'POST' });
      }
    } catch {
      // Server mungkin unreachable, tapi user jangan sampai stuck di app
    } finally {
      await clearSession();
    }
  };

  const setProfilePictureUrl = useCallback((url) => {
    setProfilePicture(url);
    if (url === null || url === undefined) {
      AsyncStorage.removeItem(PROFILE_PICTURE_KEY).catch(() => {});
    } else {
      AsyncStorage.setItem(PROFILE_PICTURE_KEY, url).catch(() => {});
    }
  }, []);

  const setUserRole = useCallback((id) => {
    setRolesId(id ?? null);
    if (id === null || id === undefined) {
      AsyncStorage.removeItem(ROLES_KEY).catch(() => {});
    } else {
      AsyncStorage.setItem(ROLES_KEY, String(id)).catch(() => {});
    }
  }, []);

  const setCurrentUserId = useCallback((id) => {
    setUserId(id ?? null);
    if (id === null || id === undefined) {
      AsyncStorage.removeItem(USER_ID_KEY).catch(() => {});
    } else {
      AsyncStorage.setItem(USER_ID_KEY, String(id)).catch(() => {});
    }
  }, []);

  return (
    <AuthContext.Provider
      value={{
        token, login, logout,
        profilePicture, setProfilePictureUrl,
        rolesId, setUserRole,
        userId, setCurrentUserId,
        restoring,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
};
