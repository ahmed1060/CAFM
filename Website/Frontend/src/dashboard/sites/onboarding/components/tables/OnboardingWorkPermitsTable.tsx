import BaseTable, {
  type ColumnProps,
} from "@/core/components/ui/tables/BaseTable";
import { Badge, Button, HStack, Text, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { enumLabel } from "@/core/utils/enumLabels";
import { LuPencil, LuTrash2 } from "react-icons/lu";
import type { WorkPermitType } from "@/dashboard/safety/types/safety.types";
import PermitTypeBadge from "@/dashboard/safety/components/PermitTypeBadge";
import { usePermissions } from "@/core/hooks/usePermissions";
import { a11yLabel } from "@/core/utils/a11y";

interface OnboardingWorkPermitsTableProps {
  items: WorkPermitType[];
  isLoading: boolean;
  total: number;
  page: number;
  pageSize: number;
  onPageChange: (page: number) => void;
  onPageSizeChange: (pageSize: string) => void;
  onSearch: (value: string) => void;
  onEdit: (permit: WorkPermitType) => void;
  onDelete: (permit: WorkPermitType) => void;
  tableHeadingSlot?: React.ReactNode;
}

export default function OnboardingWorkPermitsTable({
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
}: OnboardingWorkPermitsTableProps) {
  const { checkPermission } = usePermissions();
  const { t } = useTranslation("safety");
  const { t: tCore } = useTranslation();

  const columns: ColumnProps<WorkPermitType>[] = [
    {
      id: "permit_number",
      name: "Checklist #",
      render: (item) => (
        <Text fontFamily="monospace" color="gray.500">
          {item.checklist_number}
        </Text>
      ),
    },
    {
      id: "name",
      name: t("work_permit.table.name"),
      render: (item) => (
        <VStack alignItems="start" gap={0}>
          <Text fontWeight="bold">{item.name}</Text>
          <Text fontSize="xs" color="gray.500">
            {item.description}
          </Text>
        </VStack>
      ),
    },
    {
      id: "permit_type",
      name: t("work_permit.permit_type.label"),
      render: (item) => <PermitTypeBadge permit={item} />,
    },
    {
      id: "category",
      name: t("work_permit.table.category"),
      render: (item) => (
        <Badge variant="outline">
          {enumLabel("safety_category", item.category_id, item.category)}
        </Badge>
      ),
    },
    {
      id: "items_count",
      name: t("work_permit.table.items"),
      render: (item) => <Text textAlign="center">{item.tasks?.length || 0}</Text>,
    },
    {
      id: "mandatory",
      name: t("work_permit.table.mandatory"),
      render: (item) => (
        <Badge colorPalette={item.mandatory ? "red" : "gray"}>
          {item.mandatory
            ? t("work_permit.table.yes")
            : t("work_permit.table.no")}
        </Badge>
      ),
    },
    {
      id: "actions",
      name: tCore("table.actions"),
      props: {
        textAlign: "end",
      },
      render: (item) => (
        <HStack justify="end">
          {checkPermission("work_permits.edit") && (
            <Button aria-label={a11yLabel("edit")}
              size="sm"
              variant="outline"
              title={tCore("actions.edit")}
              onClick={() => onEdit(item)}
            >
              <LuPencil />
            </Button>
          )}
          {checkPermission("work_permits.delete") && (
            <Button aria-label={a11yLabel("delete")}
              size="sm"
              variant="outline"
              colorPalette="red"
              title={tCore("actions.delete")}
              onClick={() => onDelete(item)}
            >
              <LuTrash2 />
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
      onPageChange={onPageChange}
      onChangePageSize={onPageSizeChange}
      onSearch={onSearch}
      tableHeadingSlot={tableHeadingSlot}
    />
  );
}
