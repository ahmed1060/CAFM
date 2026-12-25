import {
  Box,
  Button,
  HStack,
  Input,
  InputGroup,
  Table,
  Text,
  VStack,
  type InputProps,
  type StackProps,
  type TableColumnHeaderProps,
  type TableRootProps,
} from "@chakra-ui/react";
import React, { useState, useMemo, type InputEvent } from "react";
import BasePagination from "./BasePagination";
import TableShowRecordsNumbers from "./TableShowRecordsNumbers";
import { useTranslation } from "react-i18next";
import BaseLoader from "../loaders/BaseLoader";
import { Checkbox } from "../checkbox";
import { LuSearch, LuX } from "react-icons/lu";
import { useSearchParams } from "react-router";
import BaseEmptyState from "../emptyStats/BaseEmptyState";

export interface ColumnProps<T> {
  id: string;
  name: React.ReactNode;
  props?: TableColumnHeaderProps;
  render: (item: T) => React.ReactNode;
}

export interface BaseTableProps<T> {
  columns: ColumnProps<T>[];
  items: T[];
  isLoading?: boolean;
  /** The list query failed: show an error with a Retry button instead of "no data" (P1-22, FE-06). */
  isError?: boolean;
  onRetry?: () => void;
  props?: TableRootProps;
  searchProps?: InputProps;
  tableHeadingSlot?: React.ReactNode;
  length: number;
  pageSize: number;
  hideSearch?: boolean;
  page: number;
  searchPlaceholder?: string;
  onPageChange: (page: number) => void;
  onSearch?: (value: string) => void;
  onChangePageSize?: (value: string) => void;
  PagepaginationProps?: StackProps;
  hidePagination?: boolean;
  // Multi-select props
  selectable?: boolean;
  selectedRowKeys?: (string | number)[];
  defaultSelectedRowKeys?: (string | number)[];
  onSelectionChange?: (
    selectedKeys: (string | number)[],
    selectedRows: T[],
  ) => void;
  onSelectedRowsChange?: (selectedRows: T[]) => void;
  getRowId?: (item: T) => string | number;
  isRowSelectable?: (item: T) => boolean;
  selectOnRowClick?: boolean;
  selectionColumnProps?: TableColumnHeaderProps;
  selectedActionsSlot?:
    | React.ReactNode
    | ((
        selectedKeys: (string | number)[],
        selectedRows: T[],
        deselectAll: () => void,
      ) => React.ReactNode);
}

interface TableRowProps<T> {
  item: T;
  rowId: string | number;
  isSelected: boolean;
  isSelectableRow: boolean;
  selectable: boolean;
  selectOnRowClick: boolean;
  columns: ColumnProps<T>[];
  handleRowSelect: (id: string | number, checked: boolean) => void;
  t: (key: string, options?: any) => string;
}
let timeout: ReturnType<typeof setTimeout> | null = null;

function TableRowInner<T>({
  item,
  rowId,
  isSelected,
  isSelectableRow,
  selectable,
  selectOnRowClick,
  columns,
  handleRowSelect,
  t,
}: TableRowProps<T>) {
  return (
    <Table.Row
      key={rowId}
      data-selected={isSelected ? "" : undefined}
      bg={isSelected ? "brand.50" : undefined}
      _dark={{ bg: isSelected ? "teal.950" : undefined }}
      cursor={
        selectable && selectOnRowClick && isSelectableRow
          ? "pointer"
          : undefined
      }
      onClick={(e) => {
        if (!selectable || !selectOnRowClick || !isSelectableRow) return;

        const target = e.target as HTMLElement;

        if (
          target.closest(
            'button, a, input, select, textarea, [role="button"], [role="checkbox"]',
          )
        ) {
          return;
        }

        handleRowSelect(rowId, !isSelected);
      }}>
      {selectable && (
        <Table.Cell
          w="48px"
          minW="48px"
          maxW="48px"
          px="3"
          textAlign="center"
          onClick={(e) => e.stopPropagation()}>
          <Checkbox
            checked={isSelected}
            disabled={!isSelectableRow}
            onCheckedChange={(details) =>
              handleRowSelect(rowId, !!details.checked)
            }
            aria-label={t("table.select_row", {
              defaultValue: "Select row",
            })}
          />
        </Table.Cell>
      )}

      {columns?.map((column) => (
        <Table.Cell
          key={column.id}
          _after={
            column.id === "actions"
              ? {
                  content: '""',
                  position: "absolute",
                  top: 0,
                  left: "-10px",
                  height: "100%",
                  width: "10px",
                  boxShadow: "inset -8px 0 8px -8px rgba(0,0,0,0.2)",
                  pointerEvents: "none",
                }
              : undefined
          }
          minW="fit-content"
          whiteSpace="nowrap"
          {...column.props}
          position={column.id === "actions" ? "sticky" : "static"}
          insetEnd={0}
          bg={column.id === "actions" ? (isSelected ? "brand.50" : "bg") : ""}
          _dark={
            column.id === "actions"
              ? {
                  bg: isSelected ? "teal.950" : "bg",
                }
              : undefined
          }>
          {column.render(item)}
        </Table.Cell>
      ))}
    </Table.Row>
  );
}

const TableRow = React.memo(TableRowInner) as typeof TableRowInner;

export default function BaseTable<T extends { id: string | number }>({
  columns,
  items,
  isLoading,
  isError = false,
  onRetry,
  props,
  tableHeadingSlot,
  length,
  pageSize,
  page,
  PagepaginationProps,
  hidePagination = false,
  onPageChange,
  onChangePageSize,
  // Search props
  searchProps,
  hideSearch = false,
  searchPlaceholder,
  onSearch,
  // Multi-select props
  selectable = false,
  selectedRowKeys,
  defaultSelectedRowKeys = [],
  onSelectionChange,
  onSelectedRowsChange,
  getRowId,
  isRowSelectable,
  selectOnRowClick = false,
  selectionColumnProps,
  selectedActionsSlot,
}: BaseTableProps<T>) {
  const { t } = useTranslation();
  const [searchParams] = useSearchParams();
  const [searchKey, setSearchKey] = useState(
    searchParams.get("search_key") || "",
  );

  // Selection internal state for uncontrolled mode
  const [internalSelectedKeys, setInternalSelectedKeys] = useState<
    (string | number)[]
  >(defaultSelectedRowKeys);

  const currentSelectedKeys = useMemo(
    () =>
      selectedRowKeys !== undefined ? selectedRowKeys : internalSelectedKeys,
    [selectedRowKeys, internalSelectedKeys],
  );

  const selectedKeySet = useMemo(
    () => new Set(currentSelectedKeys),
    [currentSelectedKeys],
  );

  const selectableItems = useMemo(
    () =>
      items?.filter((item) =>
        isRowSelectable ? isRowSelectable(item) : true,
      ) || [],
    [items, isRowSelectable],
  );

  const selectedRows = useMemo(
    () =>
      items?.filter((item) =>
        selectedKeySet.has(getRowId ? getRowId(item) : item.id),
      ) || [],
    [items, selectedKeySet, getRowId],
  );

  const selectedCountInCurrentItems = useMemo(
    () =>
      selectableItems.filter((item) =>
        selectedKeySet.has(getRowId ? getRowId(item) : item.id),
      ).length,
    [selectableItems, selectedKeySet, getRowId],
  );

  const allSelected =
    selectableItems.length > 0 &&
    selectedCountInCurrentItems === selectableItems.length;

  const isIndeterminate = selectedCountInCurrentItems > 0 && !allSelected;

  const headerChecked: boolean | "indeterminate" = allSelected
    ? true
    : isIndeterminate
      ? "indeterminate"
      : false;

  const handleSelectAll = (checked: boolean) => {
    let nextKeys: (string | number)[];
    if (checked) {
      const currentSelectableIds = selectableItems.map((item) =>
        getRowId ? getRowId(item) : item.id,
      );
      nextKeys = Array.from(
        new Set([...currentSelectedKeys, ...currentSelectableIds]),
      );
    } else {
      const currentSelectableIdSet = new Set(
        selectableItems.map((item) => (getRowId ? getRowId(item) : item.id)),
      );
      nextKeys = currentSelectedKeys.filter(
        (id) => !currentSelectableIdSet.has(id),
      );
    }

    if (selectedRowKeys === undefined) {
      setInternalSelectedKeys(nextKeys);
    }
    const nextSelectedRows = (items || []).filter((item) =>
      nextKeys.includes(getRowId ? getRowId(item) : item.id),
    );
    onSelectionChange?.(nextKeys, nextSelectedRows);
    onSelectedRowsChange?.(nextSelectedRows);
  };

  const handleRowSelect = (id: string | number, checked: boolean) => {
    let nextKeys: (string | number)[];
    if (checked) {
      nextKeys = currentSelectedKeys.includes(id)
        ? currentSelectedKeys
        : [...currentSelectedKeys, id];
    } else {
      nextKeys = currentSelectedKeys.filter((key) => key !== id);
    }

    if (selectedRowKeys === undefined) {
      setInternalSelectedKeys(nextKeys);
    }
    const nextSelectedRows = (items || []).filter((item) =>
      nextKeys.includes(getRowId ? getRowId(item) : item.id),
    );
    onSelectionChange?.(nextKeys, nextSelectedRows);
    onSelectedRowsChange?.(nextSelectedRows);
  };

  const handleDeselectAll = () => {
    const nextKeys: (string | number)[] = [];
    if (selectedRowKeys === undefined) {
      setInternalSelectedKeys(nextKeys);
    }
    onSelectionChange?.(nextKeys, []);
    onSelectedRowsChange?.([]);
  };

  const handleSearchChange = (e: InputEvent<HTMLInputElement>) => {
    if (timeout) {
      clearTimeout(timeout);
    }
    timeout = setTimeout(() => {
      onSearch?.((e.target as HTMLInputElement).value);
    }, 500);
  };

  return (
    <VStack alignItems="stretch" pos="relative" gap="4">
      {/* table Heading Search */}
      <HStack justifyContent="space-between" overflow="auto">
        {!hideSearch && (
          <InputGroup flex="1" startElement={<LuSearch />}>
            <Input
              aria-label={t("filters.search")}
              {...searchProps}
              placeholder={
                searchPlaceholder ||
                searchProps?.placeholder ||
                t("filters.search")
              }
              maxW="xs"
              onInput={handleSearchChange}
              onChange={(e) => setSearchKey(e.target.value)}
              value={searchKey}
            />
          </InputGroup>
        )}
        {tableHeadingSlot}
      </HStack>
      {/* Table Bulk Actions */}
      {selectable && selectedActionsSlot && currentSelectedKeys.length > 0 && (
        <HStack
          bg="brand.50"
          _dark={{ bg: "teal.950" }}
          borderWidth="1px"
          borderColor="brand.200"
          rounded="lg"
          px="4"
          py="2.5"
          justifyContent="space-between"
          alignItems="center"
          flexWrap="wrap"
          gap="2">
          <HStack gap="4" alignItems="center">
            <Text
              fontSize="sm"
              fontWeight="medium"
              color="brand.800"
              _dark={{ color: "brand.200" }}>
              {t("table.selected_count", {
                count: currentSelectedKeys.length,
                defaultValue: `${currentSelectedKeys.length} selected`,
              })}
            </Text>
            <Button
              size="xs"
              variant="subtle"
              colorPalette="black"
              onClick={handleDeselectAll}>
              <LuX />
              {t("table.deselect_all", {
                defaultValue: "Deselect all",
              })}
            </Button>
          </HStack>
          <HStack gap="2">
            {typeof selectedActionsSlot === "function"
              ? selectedActionsSlot(
                  currentSelectedKeys,
                  selectedRows,
                  handleDeselectAll,
                )
              : selectedActionsSlot}
          </HStack>
        </HStack>
      )}
      {/* Table Data */}
      <VStack bg="bg" alignItems="stretch" rounded="lg">
        <Box overflow="auto" rounded="lg">
          {isLoading ? (
            <BaseLoader minH="200px" w="full" />
          ) : (
            <Table.ScrollArea maxH="400px" h="auto" rounded="lg">
              <Table.Root
                stickyHeader
                interactive
                size="sm"
                variant="outline"
                {...props}>
                <Table.Header zIndex={-99}>
                  <Table.Row>
                    {selectable && (
                      <Table.ColumnHeader
                        bg="gray.100"
                        w="48px"
                        minW="48px"
                        maxW="48px"
                        px="3"
                        textAlign="center"
                        {...selectionColumnProps}>
                        <Checkbox
                          checked={headerChecked}
                          disabled={selectableItems.length === 0}
                          onCheckedChange={(details) =>
                            handleSelectAll(!!details.checked)
                          }
                          aria-label={t("table.select_all", {
                            defaultValue: "Select all",
                          })}
                        />
                      </Table.ColumnHeader>
                    )}
                    {columns?.map((column) => (
                      <Table.ColumnHeader
                        bg="gray.100"
                        key={column.id}
                        minW={"fit-content"}
                        whiteSpace="nowrap"
                        {...column.props}
                        insetEnd={0}
                        textAlign={
                          column.id === "actions" ? "center" : "start"
                        }>
                        {column.name}
                      </Table.ColumnHeader>
                    ))}
                  </Table.Row>
                </Table.Header>
                <Table.Body>
                  {items?.map((item) => {
                    const rowId = getRowId ? getRowId(item) : item.id;
                    const isSelected = selectedKeySet.has(rowId);
                    const isSelectableRow = isRowSelectable
                      ? isRowSelectable(item)
                      : true;

                    return (
                      <TableRow
                        key={rowId}
                        item={item}
                        rowId={rowId}
                        isSelected={isSelected}
                        isSelectableRow={isSelectableRow}
                        selectable={selectable}
                        selectOnRowClick={selectOnRowClick}
                        columns={columns}
                        handleRowSelect={handleRowSelect}
                        t={t}
                      />
                    );
                  })}
                </Table.Body>
              </Table.Root>
            </Table.ScrollArea>
          )}
          {isError && !isLoading && (
            <VStack py="10" gap="3" role="alert">
              <Text color="fg.error">{t("errors.failed_to_load")}</Text>
              {onRetry && (
                <Button size="sm" variant="outline" onClick={onRetry}>
                  {t("errors.retry")}
                </Button>
              )}
            </VStack>
          )}
          {items.length === 0 && !isLoading && !isError && <BaseEmptyState />}
        </Box>

        {(!isLoading && !hidePagination) && (
          <HStack
            {...PagepaginationProps}
            justifyContent={{ base: "center", lg: "space-between" }}
            p="4"
            wrap={{ base: "wrap", lg: "nowrap" }}>
            {/* Number of Records per page  */}
            <TableShowRecordsNumbers
              onValueChange={onChangePageSize!}
              value={[pageSize.toString()]}
            />
            {/* Number Of Pages  */}
            <BasePagination
              length={length}
              pageSize={pageSize}
              page={page}
              onPageChange={onPageChange}
            />
          </HStack>
        )}
      </VStack>
    </VStack>
  );
}
