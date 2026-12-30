import i18n from "@/core/lib/i18n";
import React, { useRef, useEffect } from "react";
import { useVirtualizer } from "@tanstack/react-virtual";

interface VirtualizedListProps<T> {
  items: T[];
  renderItem: (item: T, index: number) => React.ReactNode;
  onLoadMore?: () => void;
  itemHeight?: number; // Estimated height in pixels
  hasNextPage?: boolean;
  isFetchingNextPage?: boolean;
  loadMoreThreshold?: number; // How many px from the bottom to trigger load
  height?: string | number; // Container height (e.g., '500px' or '100%')
}

export function VirtualizedList<T>({
  items,
  itemHeight = 60,
  renderItem,
  hasNextPage = false,
  isFetchingNextPage = false,
  onLoadMore,
  loadMoreThreshold = 200,
  height = "600px",
}: VirtualizedListProps<T>) {
  const parentRef = useRef<HTMLDivElement>(null);

  // Initialize the virtualizer
  const rowVirtualizer = useVirtualizer({
    count: items.length,
    getScrollElement: () => parentRef.current,
    estimateSize: () => itemHeight,
    overscan: 5, // Render 5 extra items above/below viewport for smooth scrolling
  });

  const virtualItems = rowVirtualizer.getVirtualItems();

  // Handle infinite scroll / pagination check
  useEffect(() => {
    const scrollElement = parentRef.current;
    if (!scrollElement || !onLoadMore || !hasNextPage || isFetchingNextPage) {
      return;
    }

    const handleScroll = () => {
      const { scrollTop, scrollHeight, clientHeight } = scrollElement;

      // Check if user is close to the bottom
      if (scrollHeight - scrollTop - clientHeight < loadMoreThreshold) {
        onLoadMore();
      }
    };

    scrollElement.addEventListener("scroll", handleScroll);
    return () => scrollElement.removeEventListener("scroll", handleScroll);
  }, [hasNextPage, isFetchingNextPage, onLoadMore, loadMoreThreshold]);

  return (
    <div
      ref={parentRef}
      style={{
        maxHeight: height,
        overflowY: "auto",
        position: "relative",
        border: "1px solid #e2e8f0",
        borderRadius: "8px",
      }}>
      {/* Total height placeholder to force container scrolling */}
      <div
        style={{
          height: `${rowVirtualizer.getTotalSize()}px`,
          width: "100%",
          position: "relative",
        }}>
        {virtualItems.map((virtualRow) => {
          const item = items[virtualRow.index];
          return (
            <div
              key={virtualRow.key}
              data-index={virtualRow.index}
              ref={rowVirtualizer.measureElement} // Measures dynamic heights if row size varies
              style={{
                position: "absolute",
                top: 0,
                left: 0,
                width: "100%",
                transform: `translateY(${virtualRow.start}px)`,
                padding: "10px 10px 5px 10px",
              }}>
              {renderItem(item, virtualRow.index)}
            </div>
          );
        })}
      </div>

      {/* Loading Indicator at Bottom */}
      {isFetchingNextPage && (
        <div style={{ padding: "16px", textAlign: "center", color: "#64748b" }}>
          {i18n.t("form.loading_more")}
        </div>
      )}
    </div>
  );
}
