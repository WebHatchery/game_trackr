import { create } from "zustand";
import { persist } from "zustand/middleware";
import {
  clearStorageValue,
  readFrontpageToken,
  readFrontpageUser,
  readStorageValue,
  savePreferredAuthMode,
  withRedirectParam,
  writeStorageValue,
} from "@webhatchery/auth-react";
import { registerAuthTokenResolver } from "../api/client";
import type { User } from "../types";

const guestModeStorageKey = "game-trackr-guest-mode";

interface AuthState {
  user: User | null;
  token: string | null;
  isGuest: boolean;
  setAuth: (user: User, token: string) => void;
  continueAsGuest: () => void;
  logout: () => void;
}

function readFrontpageAuth(): Pick<AuthState, "user" | "token"> {
  const token = readFrontpageToken();
  const user = readFrontpageUser();
  return {
    token,
    user: token && user?.id != null ? { ...user, id: user.id } : null,
  };
}

const initialFrontpageAuth = readFrontpageAuth();
const initialGuestMode = readStorageValue(guestModeStorageKey) === "true";

const useAuthStore = create<AuthState>()(
  persist(
    (set) => ({
      user: initialFrontpageAuth.user ?? (initialGuestMode ? { id: "guest-local", display_name: "Guest", is_guest: true, auth_type: "guest" } : null),
      token: initialFrontpageAuth.token,
      isGuest: !initialFrontpageAuth.token && initialGuestMode,
      setAuth: (user, token) => {
        clearStorageValue(guestModeStorageKey);
        savePreferredAuthMode("game-trackr-auth-mode", "frontpage");
        set({ user, token, isGuest: false });
      },
      continueAsGuest: () => {
        writeStorageValue(guestModeStorageKey, "true");
        savePreferredAuthMode("game-trackr-auth-mode", "guest");
        set({ user: { id: "guest-local", display_name: "Guest", is_guest: true, auth_type: "guest" }, token: null, isGuest: true });
      },
      logout: () => {
        clearStorageValue(guestModeStorageKey);
        savePreferredAuthMode("game-trackr-auth-mode", null);
        set({ user: null, token: null, isGuest: false });
      },
    }),
    {
      name: "game-trackr-auth-ui",
      partialize: (state) => ({ isGuest: state.isGuest }),
    },
  ),
);

registerAuthTokenResolver(() => useAuthStore.getState().token ?? readFrontpageToken());

export { useAuthStore };
