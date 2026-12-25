import BaseTable, {
  type ColumnProps,
} from "@/core/components/ui/tables/BaseTable";
import { Button, Code, HStack, Icon, Text, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { LuQrCode, LuTrash2, LuPencil } from "react-icons/lu";
import type { AssetsType } from "@/dashboard/assets/types/assets.types";
import AssetsStatus from "@/dashboard/assets/components/AssetsStatus";
import { usePermissions } from "@/core/hooks/usePermissions";
import { a11yLabel } from "@/core/utils/a11y";

interface OnboardingAssetsTableProps {
  items: AssetsType[];
  isLoading: boolean;
  total: number;
  page: number;
  pageSize: number;
  onPageChange: (page: number) => void;
  onPageSizeChange: (pageSize: string) => void;
  onSearch: (value: string) => void;
  onEdit: (asset: AssetsType) => void;
  onDelete: (asset: AssetsType) => void;
  tableHeadingSlot?: React.ReactNode;
}

export default function OnboardingAssetsTable({
  items,
  isLoading,
  total,
  page,
  pageSize,
  onPageChange,
  onPageSizeChange,
  onSearch,
  onEdit,
  onDelete,
  tableHeadingSlot,
}: OnboardingAssetsTableProps) {
  const { checkPermission } = usePermissions();
  const { t, i18n } = useTranslation("assets");
  const currentLang = i18n.language as "en" | "ar";

  const columns: ColumnProps<AssetsType>[] = [
    {
      id: "Serial_Number",
      name: t("table.serial_number"),
      render: (item) => (
        <HStack gap="1">
          <Icon color="brand.700">
            <LuQrCode />
          </Icon>
          <Code variant="plain">{item.serial_number}</Code>
        </HStack>
      ),
    },
    {
      id: "Asset_Name",
      name: t("table.asset_name"),
      render: (item) => (
        <Text fontWeight="bold">
          {item.name?.[currentLang] || item.name?.en}
        </Text>
      ),
    },
    {
      id: "Category",
      name: t("table.category"),
      render: (item) => (
        <VStack alignItems="stretch" gap="0">
          <Text fontWeight="bold">
            {item.category_hierarchy?.category?.name?.[currentLang] ||
              item.category_hierarchy?.category?.name?.en}
          </Text>
          <Text fontSize="sm" color="gray.500">
            {item.category_hierarchy?.sub_category?.name?.[currentLang] ||
              item.category_hierarchy?.sub_category?.name?.en}
          </Text>
        </VStack>
      ),
    },
    {
      id: "Type",
      name: t("table.type"),
      render: (item) =>
        item.category_hierarchy?.type?.name?.[currentLang] ||
        item.category_hierarchy?.type?.name?.en,
    },
    {
      id: "Status",
      name: t("table.status"),
      render: (item) => <AssetsStatus status={item.status || "- - -"} />,
    },
    {
      id: "actions",
      name: t("table.actions"),
      props: {
        textAlign: "center",
      },
      render: (item) => (
        <HStack justify="center">
          {checkPermission("assets.edit") && (
            <Button aria-label={a11yLabel("edit")}
              variant="outline"
              size="sm"
              onClick={() => onEdit(item)}
              title={t("actions.edit")}
            >
              <LuPencil />
            </Button>
          )}
          {checkPermission("assets.delete") && (
            <Button aria-label={a11yLabel("delete")}
              variant="outline"
              size="sm"
              colorPalette="red"
              onClick={() => onDelete(item)}
              title={t("actions.delete")}
            >
              <Icon as={LuTrash2} />
            </Button>
          )}
        </HStack>
      ),
    },
  ];

  return (
    <BaseTable
      isLoading={isLoading}
      columns={columns}
      items={items}
      length={total}
      pageSize={pageSize}
      page={page}
      onSearch={onSearch}
      onPageChange={onPageChange}
      onChangePageSize={onPageSizeChange}
      tableHeadingSlot={tableHeadingSlot}
    />
  );
}
