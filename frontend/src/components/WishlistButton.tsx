import { Bookmark, BookmarkCheck } from "lucide-react";
import { selectHas, useWishlistStore } from "../stores/useWishlistStore";
import type { GameSummary } from "../types";

export function WishlistButton({ game }: { game: GameSummary }) {
  const onWishlist = useWishlistStore(selectHas(game.id));
  const add = useWishlistStore((state) => state.add);
  const remove = useWishlistStore((state) => state.remove);

  const toggle = () => {
    void (onWishlist ? remove(game.id) : add(game));
  };

  return (
    <button
      type="button"
      onClick={(event) => {
        event.preventDefault();
        event.stopPropagation();
        toggle();
      }}
      title={onWishlist ? "Remove from wishlist" : "Add to wishlist"}
      className={`rounded-lg p-1.5 transition-colors ${
        onWishlist
          ? "text-violet-400 hover:text-violet-300"
          : "text-slate-500 hover:text-slate-300"
      }`}
    >
      {onWishlist ? <BookmarkCheck size={18} /> : <Bookmark size={18} />}
    </button>
  );
}
