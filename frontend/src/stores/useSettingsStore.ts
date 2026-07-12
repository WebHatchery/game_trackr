import { create } from "zustand";
import { persist } from "zustand/middleware";

interface SettingsState {
  /** Platform slugs the user owns; empty means "show everything". */
  ownedPlatforms: string[];
  togglePlatform: (slug: string) => void;
}

const useSettingsStore = create<SettingsState>()(
  persist(
    (set) => ({
      ownedPlatforms: [],
      togglePlatform: (slug) =>
        set((state) => ({
          ownedPlatforms: state.ownedPlatforms.includes(slug)
            ? state.ownedPlatforms.filter((owned) => owned !== slug)
            : [...state.ownedPlatforms, slug],
        })),
    }),
    {
      name: "game-trackr-settings",
    },
  ),
);

export { useSettingsStore };
