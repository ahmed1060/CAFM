import { useTranslation } from "react-i18next";
// dropdown list component
import { useVirtualizer } from "@tanstack/react-virtual";
import { useRef, useState, useMemo, useEffect, useEffectEvent } from "react";

import { isBlankValue, onlyChoice } from "./onlyChoice";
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
  /** The name a screen reader says, for a field with no label or placeholder. */
  inputLabel?: string;
  loading?: boolean;
  value?: (string | number)[];
  /**
   * For a required field only (CC-26): when the list holds one choice, it is picked by itself
   * and the field is dimmed. Never on a filter or an optional field.
   */
  autoSelectSingle?: boolean;
}

export default function BaseSelect({
  options,
  label,
  placeholder,
  inputLabel,
  icon,
  loading,
  value,
  autoSelectSingle = false,
  ...props
}: BaseSelectProps) {
  const { t } = useTranslation();
  const only =
    autoSelectSingle && !loading && !props.disabled ? onlyChoice(options) : null;
  const onlyValue = only ? String(only.value) : null;
  const picked = (value ?? []).filter((v) => !isBlankValue(v)).map(String);
  const waitsForOnly = onlyValue !== null && picked.length === 0;
  // A saved value that is not in the list stays as it is, and the field stays open.
  const lockedToOnly = onlyValue !== null && picked.length === 1 && picked[0] === onlyValue;

  const pickOnly = useEffectEvent(() => {
    if (!only) return;
    props.onValueChange?.({ value: [String(only.value)], items: [only] });
  });

  useEffect(() => {
    if (!waitsForOnly) return;
    // After the form's own effects: some clear a field when the one above it changes.
    const timer = setTimeout(() => pickOnly());
    return () => clearTimeout(timer);
  }, [waitsForOnly, onlyValue]);

  // With several choices the input stays free for searching, so the chosen names show in its place.
  const pickedNames = props.multiple
    ? options.filter((opt) => picked.includes(String(opt.value))).map((opt) => opt.label).join(", ")
    : "";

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
        disabled={props.disabled || lockedToOnly}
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
              aria-label={inputLabel}
              placeholder={pickedNames || placeholder}
              _placeholder={pickedNames ? { color: "fg" } : undefined}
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
                  {t("form.no_results_found")}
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
