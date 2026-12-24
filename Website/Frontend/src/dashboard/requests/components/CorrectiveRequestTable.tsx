import { TechnicianUnavailableBadge } from "@/core/components/ui/Alerts/TechnicianUnavailable";
import BaseTable, {
  type ColumnProps,
} from "@/core/components/ui/tables/BaseTable";
import {
  Badge,
  Button,
  HStack,
  Icon,
  Input,
  Text,
  Textarea,
  VStack,
} from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { localizedName } from "../hooks/departmentOptionsQuery";
import { LuEye } from "react-icons/lu";
import { useNavigate } from "react-router";
import type { CorrectiveRequestType } from "../types/requests.types";
import {
  getPriorityColor,
  getStatusColor,
} from "../utils/requests.constants";
import moment from "moment";
import { PermissionGuard } from "@/core/components/ui/PermissionGuard";
import {
  useReOpenWorkOrder,
  useSetOnHoldWorkOrder,
} from "../hooks/requestsMutations";
import { useState } from "react";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { Controller, useForm } from "react-hook-form";
import BaseField from "@/core/components/ui/form/BaseField";
import { a11yLabel } from "@/core/utils/a11y";
import { enumLabel } from "@/core/utils/enumLabels";

interface CorrectiveRequestTableProps {
  items: CorrectiveRequestType[];
  isLoading: boolean;
  total: number;
  page: number;
  pageSize: number;
  onPageChange: (page: number) => void;
  onPageSizeChange: (pageSize: string) => void;
  onSearch: (value: string) => void;
  status: number;
}

export default function CorrectiveRequestTable({
  items,
  isLoading,
  total,
  page,
  pageSize,
  onPageChange,
  onPageSizeChange,
  onSearch,
}: CorrectiveRequestTableProps) {
  const [openOnHold, setOpenOnHold] = useState(false);
  const [selectedItemId, setSelectedItemId] = useState<number | null>(null);

  const { t, i18n } = useTranslation("requests");
  const navigate = useNavigate();

  const { mutate: reopenWorkOrder, isPending: isReopening } =
    useReOpenWorkOrder();
  const { mutate: setOnHoldWorkOrder, isPending: isSettingOnHold } =
    useSetOnHoldWorkOrder();

  const {
    register,
    handleSubmit,
    control,
    reset,
    formState: { errors },
  } = useForm<{
    reason: string;
    remarks: string;
  }>();

  function onSubmit(remarks: { reason: string; remarks: string }) {
    if (!selectedItemId) return;

    setOnHoldWorkOrder(
      {
        requestId: selectedItemId,
        remarks: {
          reason: remarks.reason,
          remarks: remarks.remarks,
        },
      },
      {
        onSuccess: () => {
          setOpenOnHold(false);
          setSelectedItemId(null);
          reset({
            reason: "",
            remarks: "",
          });
        },
      },
    );
  }

  const columns: ColumnProps<CorrectiveRequestType>[] = [
    {
      id: "id",
      name: t("corrective.table.wo_number"),
      render: (item) => (
        <Text fontWeight="semibold" color="gray.800" fontFamily="monospace">
          {item.wo_number || "- - -"}
        </Text>
      ),
    },
    {
      id: "type",
      name: t("corrective.create.form.department"),
      render: (item) => (
        <Text textTransform="capitalize">
          {/* The department is the type (P1-31, contract C3); older records show their type. */}
          {item.department_name
            ? localizedName(item.department_name, i18n.language)
            : item.service_type
              ? enumLabel("service_type", item.service_type, "- - -")
              : "- - -"}
        </Text>
      ),
    },
    {
      id: "description",
      name: t("corrective.table.description"),
      render: (item) => (
        <Text textTransform="capitalize" truncate maxW="200px">
          {item.description || "- - -"}
        </Text>
      ),
    },
    {
      id: "site_name",
      name: t("corrective.table.site"),
      render: (item) => (
        <Text fontWeight="semibold">
          {item.site_name?.[i18n.language as "en" | "ar"] || "- - -"}
        </Text>
      ),
    },
    {
      id: "location",
      name: t("corrective.table.location"),
      render: (item) => (
        <Text textTransform="capitalize">{item.location || "- - -"}</Text>
      ),
    },
    {
      id: "unit",
      name: t("corrective.table.unit"),
      render: (item) => (
        <Text textTransform="capitalize">
          {item.unit_name?.[i18n.language as "en" | "ar"] || "- - -"}
        </Text>
      ),
    },
    {
      id: "priority",
      name: t("corrective.table.priority"),
      render: (item) => (
        <Badge
          colorPalette={
            item?.priority ? (getPriorityColor[item.priority] ?? "gray") : "gray"
          }>
          {item?.priority
            ? enumLabel("work_order_priority", item.priority, "- - -")
            : "- - -"}
        </Badge>
      ),
    },
    {
      id: "status",
      name: t("corrective.table.status"),
      render: (item) => (
        <Badge
          colorPalette={item?.status ? (getStatusColor[item.status] ?? "gray") : "green"}>
          {item?.status ? t(`corrective.statuses.${item.status}`, { defaultValue: enumLabel("work_order_status", item.status) }) : "- - -"}
        </Badge>
      ),
    },
    {
      id: "reported_by",
      name: t("corrective.table.reported_by"),
      render: (item) => (
        <Text textTransform="capitalize">
          {item.reportedBy?.full_name || "- - -"}
        </Text>
      ),
    },
    {
      id: "assigned_to",
      name: t("corrective.table.assigned_to"),
      render: (item) =>
        item.technician_unavailable ? (
          <TechnicianUnavailableBadge />
        ) : (
          <Text textTransform="capitalize">
            {item.assignedTo?.full_name || "- - -"}
          </Text>
        ),
    },
    {
      id: "created_at",
      name: t("corrective.table.time"),
      render: (item) => (
        <Text fontSize="sm">
          {item.created_at
            ? moment(item.created_at)
                .locale(i18n.language)
                .format("YYYY-MM-DD , h:mm A")
            : "- - -"}
        </Text>
      ),
    },
    {
      id: "actions",
      name: t("corrective.table.actions"),
      props: { textAlign: "end" },
      render: (item) => (
        <HStack justify="end">
          <PermissionGuard permission="corrective_requests.view_details">
            <Button aria-label={a11yLabel("view")}
              size="sm"
              variant="outline"
              onClick={() => navigate(`/corrective-requests/${item.id}`)}>
              <Icon as={LuEye} size="sm" />
            </Button>
          </PermissionGuard>

          <PermissionGuard permission="work_orders.resume">
            {item.status === 5 && !item.technician_unavailable && (
              <Button
                size="sm"
                onClick={() => reopenWorkOrder(item.id)}
                // loading={isReopening}
                disabled={isReopening}>
                {t("corrective.table.resume")}
              </Button>
            )}
          </PermissionGuard>

          <PermissionGuard permission="corrective_requests.reopen">
            {(item.status === 4 || item.status === 7) && (
              <Button
                size="sm"
                colorPalette="orange"
                onClick={() => {
                  setSelectedItemId(item.id);
                  setOpenOnHold(true);
                }}>
                {t("corrective.table.on_hold")}
              </Button>
            )}
          </PermissionGuard>
        </HStack>
      ),
    },
  ];

  return (
    <>
      <BaseDialog
        open={openOnHold}
        title={t("corrective.on_hold_dialog.title")}
        description={t("corrective.on_hold_dialog.description")}
        onOpenChange={() => {
          setOpenOnHold(false);
          setSelectedItemId(null);
        }}
        size="sm">
        <form onSubmit={handleSubmit(onSubmit)}>
          <VStack gap={4} align="stretch">
            <Controller
              control={control}
              name="reason"
              rules={{
                required: t("corrective.on_hold_dialog.reason_required"),
              }}
              render={({ field }) => (
                <BaseField
                  label={t("corrective.on_hold_dialog.reason_label")}
                  error={errors.reason?.message}
                  required>
                  <Input
                    {...field}
                    placeholder={t(
                      "corrective.on_hold_dialog.reason_placeholder",
                    )}
                  />
                </BaseField>
              )}
            />

            <BaseField label={t("corrective.on_hold_dialog.comment_label")}>
              <Textarea
                {...register("remarks")}
                placeholder={t("corrective.on_hold_dialog.comment_placeholder")}
                resize="vertical"
                minH="100px"
              />
            </BaseField>

            <HStack justify="flex-end" mt={2}>
              <Button
                variant="outline"
                onClick={() => {
                  setOpenOnHold(false);
                  setSelectedItemId(null);
                }}>
                {t("corrective.on_hold_dialog.cancel")}
              </Button>
              <Button
                type="submit"
                colorPalette="orange"
                loading={isSettingOnHold}>
                {t("corrective.on_hold_dialog.submit")}
              </Button>
            </HStack>
          </VStack>
        </form>
      </BaseDialog>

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
        searchPlaceholder={t("corrective.filters.search_placeholder")}
      />
    </>
  );
}
