import BaseTable, {
  type ColumnProps,
} from "@/core/components/ui/tables/BaseTable";
import {
  Badge,
  Button,
  HStack,
  Icon,
  Text,
  Stack,
  Box,
} from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import {
  LuCircleAlert,
  LuClock,
  LuEye,
  LuPencil,
  LuTrash2,
} from "react-icons/lu";
import { Link } from "react-router";
import type { PPMPlanType } from "../types/ppms.types";
import { ppmsStatusOptions } from "../utils/ppms.constants";
import { useDeletePPMPlan } from "../hooks/ppmsMutations";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { useState } from "react";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import BaseProgressBar from "@/core/components/ui/progress/BaseProgressBar";

interface PPMsTableProps {
  items: PPMPlanType[];
  isLoading: boolean;
  total: number;
  page: number;
  pageSize: number;
  onPageChange: (page: number) => void;
  onPageSizeChange: (pageSize: string) => void;
  onSearch: (value: string) => void;
  tableHeadingSlot?: React.ReactNode;
}

import { usePermissions } from "@/core/hooks/usePermissions";
import { a11yLabel } from "@/core/utils/a11y";
import { enumLabel } from "@/core/utils/enumLabels";

export default function PPMsTable({
  items,
  isLoading,
  total,
  page,
  pageSize,
  onPageChange,
  onPageSizeChange,
  onSearch,
  tableHeadingSlot,
}: PPMsTableProps) {
  const { checkPermission } = usePermissions();
  const { t, i18n } = useTranslation("ppms");
  const { t: tCore } = useTranslation();

  const currentLang = i18n.language as "en" | "ar";
  const [isOpen, setIsOpen] = useState(false);
  const [selectedItem, setSelectedItem] = useState<PPMPlanType | null>(null);
  const { mutate: deletePlan, isPending } = useDeletePPMPlan();
  function handleDeletePlan(id: number) {
    deletePlan(id, {
      onSuccess: () => {
        setIsOpen(false);
        setSelectedItem(null);
      },
    });
  }
  const columns: ColumnProps<PPMPlanType>[] = [
    {
      id: "plan_number",
      name: t("table.plan_number"),
      render: (item) => (
        <Text fontWeight="semibold">{item.plan_number || "- - -"}</Text>
      ),
    },
    {
      id: "plan_name",
      name: t("table.plan_name"),
      render: (item) => (
        <>
          <Text fontWeight="semibold">
            {item.name?.[currentLang] || "- - -"}
          </Text>
          <Text fontSize="sm" color="gray.500">
            {item?.description?.[currentLang] || "- - -"}
          </Text>
        </>
      ),
    },
    {
      id: "site",
      name: t("table.site"),
      render: (item) => (
        <>
          <Text>{item.site?.name?.[currentLang] || "- - -"}</Text>
        </>
      ),
    },
    {
      id: "frequency",
      name: t("table.frequency"),
      render: (item) => (
        <Badge variant="outline">
          {t(`frequencies.${item.frequency}`, { defaultValue: enumLabel("frequency", item.frequency) }) || "- - -"}
        </Badge>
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
            {option?.label ?? "- - -"}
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
          <HStack
            color={isPassed ? "red.500" : "inherit"}
            justifyContent={"center"}>
            {item.next_due && <Icon as={isPassed ? LuCircleAlert : LuClock} />}{" "}
            <Text fontWeight={isPassed ? "medium" : "normal"}>
              {item.next_due || "- - -"}
            </Text>
          </HStack>
        );
      },
    },
    {
      id: "last_completed",
      name: t("table.last_completed"),
      render: (item) => (
        <Box textAlign={"center"}>
          <Text>{item.last_completed || " - - -"}</Text>
        </Box>
      ),
    },
    {
      id: "assets_count",
      name: t("table.assets_count"),
      render: (item) => (
        <Box textAlign="center">
          <Text>{item.assets?.length || "0"}</Text>
        </Box>
      ),
    },
    {
      id: "completion",
      name: t("table.completion"),
      render: (item) => {
        const completion = item.completion || {
          completed_tasks: 0,
          total_tasks: 0,
          percentage: 0,
        };
        return (
          <Stack gap="1" minW="150px">
            <HStack gap="3">
              <BaseProgressBar
                value={completion.percentage}
                colorPalette="green"
                flex="1"
              />
              <Text fontSize="sm" fontWeight="bold">
                {completion.percentage}%
              </Text>
            </HStack>
            <Text fontSize="xs" color="gray.500">
              {completion.completed_tasks}/{completion.total_tasks}{" "}
              {t("table.tasks")}
            </Text>
          </Stack>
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
          {checkPermission("ppm.view_details") && (
            <Button aria-label={a11yLabel("view")} asChild size="sm" variant="outline" title={t("actions.view")}><Link to={`/ppms/${item.id}`}>
                <LuEye />
              </Link></Button>
          )}
          {checkPermission("ppm.create_plan") && (
            <Button aria-label={a11yLabel("edit")} asChild
                size="sm"
                variant="outline"
                title={t("actions.edit")}
                colorPalette="blue"><Link to={`/ppms/edit/${item.id}`}>
                <LuPencil />
              </Link></Button>
          )}
          {checkPermission("ppm.create_plan") && (
            <Button aria-label={a11yLabel("delete")}
              size="sm"
              variant="outline"
              colorPalette="red"
              title={t("actions.delete")}
              onClick={() => {
                setSelectedItem(item);
                setIsOpen(true);
              }}>
              <LuTrash2 />
            </Button>
          )}
        </HStack>
      ),
    },
  ];

  return (
    <>
      <BaseDialog
        open={isOpen}
        title={t("delete_plan_dialog.title")}
        description={t("delete_plan_dialog.description")}
        onOpenChange={() => setIsOpen(false)}>
        <HStack mb="2" alignItems={"start"}>
          <Text>{t("delete_plan_dialog.confirmation_text")}</Text>
          <Badge colorPalette="red">{selectedItem?.name[currentLang]}</Badge>
        </HStack>
        {/* P1-34 (INT-22): what happens to the plan's open work orders. */}
        <Text mb="4" fontSize="sm" color="fg.muted">
          {t("delete_plan_dialog.open_orders_note")}
        </Text>
        <HStack flexDir={"row-reverse"}>
          <Button
            onClick={() => handleDeletePlan(Number(selectedItem?.id))}
            size="sm"
            disabled={isPending}>
            {isPending ? <BaseLoader /> : t("actions.delete")}
          </Button>
          <Button
            disabled={isPending}
            onClick={() => setIsOpen(false)}
            size="sm"
            variant={"outline"}>
            {t("actions.cancel")}
          </Button>
        </HStack>
      </BaseDialog>
      <BaseTable
        hideSearch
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
        searchProps={{
          placeholder: t("filters.search_plans"),
        }}
      />
    </>
  );
}
