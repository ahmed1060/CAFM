import BaseTable, {
  type ColumnProps,
} from "@/core/components/ui/tables/BaseTable";
import { Badge, Button, HStack, Icon, Text } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { LuClock, LuPencil, LuTrash2, LuCircleAlert } from "react-icons/lu";
import type { PPMPlanType } from "@/dashboard/ppms/types/ppms.types";
import { ppmsStatusOptions } from "@/dashboard/ppms/utils/ppms.constants";
import { usePermissions } from "@/core/hooks/usePermissions";
import { a11yLabel } from "@/core/utils/a11y";
import { enumLabel } from "@/core/utils/enumLabels";

interface OnboardingPlansTableProps {
  items: PPMPlanType[];
  isLoading: boolean;
  total: number;
  page: number;
  pageSize: number;
  onPageChange: (page: number) => void;
  onPageSizeChange: (pageSize: string) => void;
  onSearch: (value: string) => void;
  onEdit: (plan: PPMPlanType) => void;
  onDelete: (plan: PPMPlanType) => void;
  tableHeadingSlot?: React.ReactNode;
}

export default function OnboardingPlansTable({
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
}: OnboardingPlansTableProps) {
  const { checkPermission } = usePermissions();
  const { t, i18n } = useTranslation("ppms");
  const { t: tCore } = useTranslation();
  const currentLang = i18n.language as "en" | "ar";

  const columns: ColumnProps<PPMPlanType>[] = [
    {
      id: "plan_number",
      name: t("table.plan_number"),
      render: (item) => <Text fontWeight="bold">{item.plan_number}</Text>,
    },
    {
      id: "plan_name",
      name: t("table.plan_name"),
      render: (item) => (
        <>
          <Text fontWeight="bold">{item.name?.[currentLang] || "-"}</Text>
          <Text fontSize="sm" color="gray.500">
            {item?.description?.[currentLang]}
          </Text>
        </>
      ),
    },
    {
      id: "frequency",
      name: t("table.frequency"),
      render: (item) => (
        <Badge variant="outline">{t(`frequencies.${item.frequency}`, { defaultValue: enumLabel("frequency", item.frequency) })}</Badge>
      ),
    },
    {
      id: "status",
      name: t("table.status"),
      render: (item) => {
        const option = ppmsStatusOptions.find(
          (opt) => opt.value === item.status,
        );
        return (
          <Badge colorPalette={option?.color || "gray"}>
            {option?.label ?? "-"}
          </Badge>
        );
      },
    },
    {
      id: "next_due",
      name: t("table.next_due"),
      render: (item) => {
        const isPassed =
          item.next_due &&
          new Date(item.next_due).setHours(0, 0, 0, 0) <
            new Date().setHours(0, 0, 0, 0);

        return (
          <HStack color={isPassed ? "red.500" : "inherit"}>
            <Icon as={isPassed ? LuCircleAlert : LuClock} />
            <Text fontWeight={isPassed ? "medium" : "normal"}>
              {item.next_due}
            </Text>
          </HStack>
        );
      },
    },
    {
      id: "actions",
      name: tCore("table.actions"),
      props: {
        textAlign: "center",
      },
      render: (item) => (
        <HStack justify="center">
          {checkPermission("ppm.create_plan") && (
            <Button aria-label={a11yLabel("edit")}
              size="sm"
              variant="outline"
              title={t("actions.edit")}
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
              title={t("actions.delete")}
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
