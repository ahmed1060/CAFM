// dropdown list component
import { useVirtualizer } from "@tanstack/react-virtual";
import { useRef, useState, useMemo, useEffect } from "react";

import {
  createListCollection,
  HStack,
  Input,
  Portal,
  Spinner,
  type ComboboxRootProps,
  Combobox,
} from "@chakra-ui/react";

export interface BaseSelectOptionsType {
  label: string;
  value?: string | number | null;
  icon?: React.ReactNode;
}

interface BaseSelectProps extends Omit<
  ComboboxRootProps,
  "collection" | "value"
> {
  options: BaseSelectOptionsType[];
  label?: string;
  icon?: React.ReactNode;
  placeholder?: string;
  loading?: boolean;
  value?: (string | number)[];
}

export default function BaseSelect({
  options,
  label,
  placeholder,
  icon,
  loading,
  value,
  ...props
}: BaseSelectProps) {
  const [inputValue, setInputValue] = useState("");
  const [searchQuery, setSearchQuery] = useState("");

  const selectedItem = useMemo(() => {
    if (props.multiple || !value || value.length === 0) return null;
    const val = value[0];
    return options.find((opt) => String(opt.value) === String(val)) || null;
  }, [options, value, props.multiple]);

  useEffect(() => {
    if (!props.multiple) {
      setInputValue(selectedItem?.label || "");
    }
  }, [selectedItem, props.multiple]);

  const filteredOptions = useMemo(() => {
    const query = searchQuery.trim().toLowerCase();
    if (!query) return options;
    return options.filter((opt) => opt.label.toLowerCase().includes(query));
  }, [options, searchQuery]);

  const collection = createListCollection({
    items: filteredOptions,
  });

  const contentRef = useRef<HTMLDivElement>(null);
  const triggerRef = useRef<HTMLButtonElement>(null);

  const virtualizer = useVirtualizer({
    count: collection.items.length,
    getScrollElement: () => contentRef.current,
    estimateSize: () => 40,
    overscan: 5,
  });

  return (
    <HStack w="full">
      {icon}
      <Combobox.Root
        key={`${value?.[0] ?? "empty"}-${selectedItem?.label ?? ""}`}
        {...props}
        collection={collection}
        value={value as string[]}
        inputValue={inputValue}
        onInputValueChange={(details) => {
          setInputValue(details.inputValue);
          setSearchQuery(details.inputValue);
        }}
        // Reset filter when dropdown closes so re-opening shows full list
        onOpenChange={(details) => {
          if (!details.open) {
            setSearchQuery("");
            if (!props.multiple) {
              setInputValue(selectedItem?.label || "");
            }
          } else {
            setSearchQuery("");
          }
          props.onOpenChange?.(details);
        }}>
        {label && <Combobox.Label>{label}</Combobox.Label>}

        <Combobox.Control>
          <Combobox.Input asChild>
            <Input
              cursor="pointer"
              placeholder={placeholder}
              onFocus={(e) => {
                e.target.select();
                e.target.style.cursor = "text";
              }}
              onClick={(e) => {
                e.stopPropagation();
                triggerRef.current?.click();
              }}
            />
          </Combobox.Input>
          <Combobox.IndicatorGroup>
            {loading && (
              <Spinner size="xs" borderWidth="1.5px" color="fg.muted" />
            )}
            <Combobox.Trigger cursor="pointer" ref={triggerRef} />
          </Combobox.IndicatorGroup>
        </Combobox.Control>

        <Portal>
          <Combobox.Positioner>
            <Combobox.Content
              zIndex={3000}
              ref={contentRef}
              overflowY="auto"
              maxH="300px"
              p="1">
              {collection.items.length === 0 ? (
                <Combobox.Empty px="3" py="2" color="fg.muted" fontSize="sm">
                  No results found
                </Combobox.Empty>
              ) : (
                <div
                  style={{
                    height: `${virtualizer.getTotalSize()}px`,
                    width: "100%",
                    position: "relative",
                  }}>
                  {virtualizer.getVirtualItems().map((virtualItem) => {
                    const item = collection.items[virtualItem.index];
                    return (
                      <Combobox.Item
                        key={virtualItem.key}
                        item={item}
                        position="absolute"
                        top="0"
                        left="0"
                        w="full"
                        h={`${virtualItem.size}px`}
                        transform={`translateY(${virtualItem.start}px)`}>
                        <HStack
                          justifyContent="space-between"
                          alignItems="center"
                          w="full">
                          <HStack>
                            {item.icon}
                            {item.label}
                          </HStack>
                          <Combobox.ItemIndicator />
                        </HStack>
                      </Combobox.Item>
                    );
                  })}
                </div>
              )}
            </Combobox.Content>
          </Combobox.Positioner>
        </Portal>
      </Combobox.Root>
    </HStack>
  );
}
