import BaseTable, {
  type ColumnProps,
} from "@/core/components/ui/tables/BaseTable";
import { Badge, Button, HStack, Text } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { LuPencil, LuTrash2 } from "react-icons/lu";
import type { ChecklistType } from "@/dashboard/ppms/types/ppms.types";
import ChecklistFrequencies from "@/dashboard/ppms/components/ChecklistFrequencies";
import { usePermissions } from "@/core/hooks/usePermissions";
import { a11yLabel } from "@/core/utils/a11y";

interface OnboardingChecklistsTableProps {
  items: ChecklistType[];
  isLoading: boolean;
  total: number;
  page: number;
  pageSize: number;
  onPageChange: (page: number) => void;
  onPageSizeChange: (pageSize: string) => void;
  onSearch: (value: string) => void;
  onEdit: (checklist: ChecklistType) => void;
  onDelete: (checklist: ChecklistType) => void;
  tableHeadingSlot?: React.ReactNode;
}

export default function OnboardingChecklistsTable({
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
}: OnboardingChecklistsTableProps) {
  const { checkPermission } = usePermissions();
  const { t, i18n } = useTranslation("ppms");
  const currentLang = i18n.language as "en" | "ar";

  const columns: ColumnProps<ChecklistType>[] = [
    {
      id: "name",
      name: t("checklist_table.checklist_name"),
      render: (item) => <Text fontWeight="bold">{item.name[currentLang]}</Text>,
    },
    {
      id: "category",
      name: t("checklist_table.category"),
      render: (item) => (
        <Badge colorPalette="blue">
          <Text>{item.category?.name[currentLang] || "-"}</Text>
        </Badge>
      ),
    },
    {
      id: "asset_type",
      name: t("checklist_table.asset_type"),
      render: (item) => (
        <Text>{item.asset_type?.name[currentLang] || "-"}</Text>
      ),
    },
    {
      id: "frequency",
      name: t("checklist_table.frequency"),
      render: (item) => <ChecklistFrequencies frequencies={item.frequencies} />,
    },
    {
      id: "tasks",
      name: t("checklist_table.tasks"),
      render: (item) => <Text>{item.tasks_count}</Text>,
    },
    {
      id: "actions",
      name: t("checklist_table.actions"),
      props: {
        textAlign: "end",
      },
      render: (item) => (
        <HStack justify="end">
          {checkPermission("ppm.create_plan") && (
            <Button aria-label={a11yLabel("edit")}
              size="sm"
              variant="outline"
              colorPalette="blue"
              onClick={() => onEdit(item)}
            >
              <LuPencil />
            </Button>
          )}
          {checkPermission("ppm.create_plan") && (
            <Button aria-label={a11yLabel("delete")}
              size="sm"
              variant="outline"
              colorPalette="red"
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
