import { formatDateTime } from "@/core/utils/dateTime";
import { TechnicianUnavailableBadge } from "@/core/components/ui/Alerts/TechnicianUnavailable";
import BaseTable, {
  type ColumnProps,
} from "@/core/components/ui/tables/BaseTable";
import { Badge, Box, Button, HStack, Icon, Text } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { localizedName } from "@/dashboard/requests/hooks/departmentOptionsQuery";
import { useNavigate } from "react-router";
import type { OpenPPMsFiltersType, OpenPPMType } from "../types/ppms.types";
import { LuCalendar, LuClock, LuEye, LuLock } from "react-icons/lu";
import { usePermissions } from "@/core/hooks/usePermissions";
import { ppmFrequency, ppmStatus } from "../utils/ppms.constants";
import { lastDueDay } from "../utils/dueDays";
import {
  useExportOpenPpms,
  useOpenPPMsBulkActions,
} from "../hooks/ppmsMutations";
import ExportButton from "@/core/components/ui/buttons/ExportButton";
import BaseConfirm from "@/core/components/ui/dialogs/BaseConfirm";
import { useState } from "react";
import { BsPersonPlusFill, BsFillTrash3Fill } from "react-icons/bs";
import { PermissionGuard } from "@/core/components/ui/PermissionGuard";
import { a11yLabel } from "@/core/utils/a11y";

interface OpenPPMsTableProps {
  items: OpenPPMType[];
  isLoading: boolean;
  total: number;
  page: number;
  pageSize: number;
  filters: OpenPPMsFiltersType;
  onPageChange: (page: number) => void;
  onPageSizeChange: (pageSize: string) => void;
  onSearch: (value: string) => void;
}

export default function OpenPPMsTable({
  items,
  isLoading,
  total,
  page,
  pageSize,
  filters,
  onPageChange,
  onPageSizeChange,
  onSearch,
}: OpenPPMsTableProps) {
  const { checkPermission } = usePermissions();
  const { t, i18n } = useTranslation("ppms");
  const { t: tCore } = useTranslation();
  const currentLang = (i18n.language || "en") as "en" | "ar";
  const navigate = useNavigate();
  const [selectedIds, setSelectedIds] = useState<(string | number)[]>([]);
  const [isDeleteConfirmOpen, setIsDeleteConfirmOpen] = useState(false);

  const { mutate: exportOpenPpms, isPending: isExporting } =
    useExportOpenPpms();
  // bulk delete mutation
  const { mutate: deleteOpenPPMs, isPending: isDeleting } =
    useOpenPPMsBulkActions();

  const handleConfirmDelete = () => {
    deleteOpenPPMs(
      { ids: selectedIds, action: "delete" },
      {
        onSuccess: () => {
          setIsDeleteConfirmOpen(false);
          setSelectedIds([]);
        },
      },
    );
  };

  const handleExport = () => {
    exportOpenPpms(filters, {
      onSuccess: (response: { data: Blob }) => {
        const url = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement("a");
        link.href = url;
        link.setAttribute("download", `open_ppms_${new Date().getTime()}.xlsx`);
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);
      },
    });
  };

  const columns: ColumnProps<OpenPPMType>[] = [
    {
      id: "ppm_number",
      name: t("table.ppm_number"),
      render: (item) => <Text fontWeight="semibold">{item.ppm_number}</Text>,
    },
    {
      id: "ppm_name",
      name: t("table.ppm_name"),
      render: (item) => (
        <Text>
          {item.ppm_name?.[currentLang] ||
            item.ppm_name?.en ||
            item.ppm_name?.ar ||
            "- - -"}
        </Text>
      ),
    },
    {
      id: "asset",
      name: t("table.asset"),
      render: (item) => (
        <Text>
          {item.asset?.name?.[currentLang] ||
            item.asset?.name?.en ||
            item.asset?.name?.ar ||
            "- - -"}
        </Text>
      ),
    },
    {
      id: "department",
      name: t("table.department"),
      render: (item) => (
        <Text>
          {item.department ? localizedName(item.department.name, i18n.language) : "- - -"}
        </Text>
      ),
    },
    {
      id: "location",
      name: t("table.location"),
      render: (item) => (
        <Text fontSize="sm" fontWeight="semibold" textAlign="center">
          {item?.asset?.location_details || "- - -"}
        </Text>
      ),
    },
    {
      id: "frequency",
      name: t("table.frequency"),
      render: (item) => (
        <Badge
          colorPalette={
            ppmFrequency.find(
              (frequency: (typeof ppmFrequency)[number]) =>
                frequency.value === Number(item.frequency),
            )?.color
          }>
          {
            ppmFrequency.find(
              (frequency: (typeof ppmFrequency)[number]) =>
                frequency.value === Number(item.frequency),
            )?.label
          }
        </Badge>
      ),
    },
    {
      id: "opened_date",
      name: t("table.opened_date"),
      render: (item) => (
        <HStack>
          <Icon as={LuCalendar} color="gray.500" />
          <Text>
            {formatDateTime(item.opened_date)}
          </Text>
        </HStack>
      ),
    },
    {
      id: "due_by_date",
      name: t("table.due_by_date"),
      render: (item) => (
        <HStack>
          <Icon as={LuClock} color="gray.500" />
          <Text>{lastDueDay(item.due_by_date)}</Text>
        </HStack>
      ),
    },
    {
      id: "site",
      name: t("table.site"),
      render: (item) => (
        <Text>
          {item.site?.name?.[currentLang] ||
            item.site?.name?.en ||
            item.site?.name?.ar ||
            "- - -"}
        </Text>
      ),
    },
    {
      id: "assigned_to",
      name: t("table.assigned_to"),
      render: (item) =>
        item.technician_unavailable ? (
          <TechnicianUnavailableBadge />
        ) : (
          <Text fontStyle={!item.assigned_to_user ? "italic" : "normal"}>
            {item.assigned_to_user?.full_name ||
              t("table.unassigned", { defaultValue: "Unassigned" })}
          </Text>
        ),
    },
    {
      id: "status",
      name: t("table.status"),
      render: (item) => {
        const status = ppmStatus.find(
          (status: (typeof ppmStatus)[number]) =>
            status.value === Number(item.status),
        );
        // "overdue": late, still assignable. "expired": late, and the company locks late PPMs.
        const scheduleStatus = item.schedule_status;
        return (
          <HStack wrap="wrap" gap={1}>
            <Badge colorPalette={status?.color}>
              <Icon as={status?.icon} />
              <Text>{t(`overview.${item.status}`, { defaultValue: status?.status ?? "" })}</Text>
            </Badge>
            {(scheduleStatus === "overdue" || scheduleStatus === "expired") && (
              <Badge colorPalette="danger">
                <Icon as={scheduleStatus === "expired" ? LuLock : LuClock} />
                <Text>{t(`late.${scheduleStatus}`)}</Text>
              </Badge>
            )}
          </HStack>
        );
      },
    },
    {
      id: "actions",
      name: tCore("table.actions"),
      props: {
        textAlign: "end",
      },
      render: (item) => (
        <HStack justify="end">
          {checkPermission("work_orders.view") && (
            <Button aria-label={a11yLabel("view")}
              size="sm"
              variant="outline"
              onClick={() => navigate(`/open-ppms/${item.id}`)}>
              <LuEye />
            </Button>
          )}
        </HStack>
      ),
    },
  ];

  return (
    <>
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
        searchProps={{
          placeholder: t("filters.search_open_ppms"),
        }}
        tableHeadingSlot={
          checkPermission("ppm.export") && (
            <Box me={5}>
              <ExportButton
                loading={isExporting}
                onExport={handleExport}
                label={t("actions.export")}
              />
            </Box>
          )
        }
        // Enable Multi-Select:
        selectable={true}
        selectedRowKeys={selectedIds}
        onSelectionChange={(selectedKeys) => {
          setSelectedIds(selectedKeys);
        }}
        selectOnRowClick={true}
        selectedActionsSlot={
          <HStack>
            <PermissionGuard permission={"work_orders.assign"}>
              <Button
                size="xs"
                colorPalette="blue"
                onClick={() => {
                  navigate("/open-ppms/assign", {
                    state: { ids: selectedIds },
                  });
                }}>
                <Icon as={BsPersonPlusFill} />
                {t("actions.bulk_assign", {
                  count: selectedIds.length,
                  defaultValue: `Bulk Assign (${selectedIds.length})`,
                })}
              </Button>
            </PermissionGuard>
            <PermissionGuard permission={"work_orders.delete"}>
              <Button
                size="xs"
                colorPalette="red"
                disabled={isDeleting || selectedIds.length === 0}
                onClick={() => setIsDeleteConfirmOpen(true)}>
                <Icon as={BsFillTrash3Fill} />
                {t("actions.delete_selected", {
                  count: selectedIds.length,
                  defaultValue: `Delete Selected (${selectedIds.length})`,
                })}
              </Button>
            </PermissionGuard>
          </HStack>
        }
      />
      <PermissionGuard permission={"work_orders.delete"}>
        <BaseConfirm
          open={isDeleteConfirmOpen}
          onOpenChange={setIsDeleteConfirmOpen}
          onConfirm={handleConfirmDelete}
          isPending={isDeleting}
          title={t("bulk_delete.title", { defaultValue: "Confirm Deletion" })}
          description={t("bulk_delete.description", {
            defaultValue:
              "Are you sure you want to delete the selected PPMs? This action cannot be undone.",
          })}
          confirmText={t("actions.delete", { defaultValue: "Delete" })}
        />
      </PermissionGuard>
    </>
  );
}
