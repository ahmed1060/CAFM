import { usePermissions } from "@/core/hooks/usePermissions";
import BaseAlert from "@/core/components/ui/Alerts/BaseAlert";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseTable, {
  type ColumnProps,
} from "@/core/components/ui/tables/BaseTable";
import {
  Badge,
  HStack,
  Icon,
  Text,
  VStack,
  Button,
  IconButton,
} from "@chakra-ui/react";
import { LuClock, LuPlus, LuPencil, LuTrash2 } from "react-icons/lu";
import type { SiteType } from "../../types/sites.types";
import { slaPriorityOptions } from "../../utils/sites.constants";
import {
  slaDepartmentOptions,
  useGetSiteDepartments,
} from "../../hooks/siteDepartmentsQuery";
import { useGetSiteSLA } from "../../hooks/siteSLAQueries";
import type { SLAType } from "../../types/slas.types";
import { useState } from "react";
import type { AxiosRequestConfig } from "axios";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import SLAModal from "./SLAModal";
import DeleteSLADialog from "./DeleteSLADialog";
import { useTranslation } from "react-i18next";

export default function SLAConfiguration({ site }: { site?: SiteType }) {
  const { t, i18n } = useTranslation("sites");
  const { checkPermission } = usePermissions();
  const canEdit = checkPermission("sites.edit_sla");
  const [params, setParams] = useState<AxiosRequestConfig["params"]>({
    page: 1,
    per_page: 10,
    site_id: site?.id,
  });
  const { data: offerings } = useGetSiteDepartments(site?.id);
  const departmentOptions = slaDepartmentOptions(offerings, i18n.language);
  // P1-31 (D1): SLAs are listed per department; the first department the site offers is shown first.
  const departmentId: string | undefined =
    params.department_id ?? departmentOptions[0]?.value;
  const { data, isLoading } = useGetSiteSLA(
    { ...params, department_id: departmentId },
    { enabled: !!departmentId },
  );

  const [isModalOpen, setIsModalOpen] = useState(false);
  const [isDeleteOpen, setIsDeleteOpen] = useState(false);
  const [selectedSLA, setSelectedSLA] = useState<SLAType | undefined>();
  const [slaToDelete, setSlaToDelete] = useState<SLAType | null>(null);

  const SLAs = data?.data?.data || [];
  const SLAsMeta = data?.data?.meta;

  const handleEdit = (sla: SLAType) => {
    setSelectedSLA(sla);
    setIsModalOpen(true);
  };

  const handleAdd = () => {
    setSelectedSLA(undefined);
    setIsModalOpen(true);
  };

  const handleDeleteTrigger = (sla: SLAType) => {
    setSlaToDelete(sla);
    setIsDeleteOpen(true);
  };

  const columns: ColumnProps<SLAType>[] = [
    {
      id: "Priority",
      name: t("overview.priority"),
      render(item) {
        const priority = slaPriorityOptions.find(
          (option) => String(option.value) === String(item.priority),
        );
        return (
          <Badge colorPalette={priority?.color || "gray"}>
            {priority?.label}
          </Badge>
        );
      },
    },

    {
      id: "ResponseTime",
      name: (
        <VStack alignItems="stretch" gap="1">
          <Text>{t("overview.response_time")}</Text>
          <Text fontSize="xs" color="gray.500">
            {t("overview.working_hours_paren")}
          </Text>
        </VStack>
      ),
      props: {
        textAlign: "center",
      },
      render(item) {
        return (
          <Text fontWeight="medium">
            {item.response_time_during_minutes} {t("overview.min")}
          </Text>
        );
      },
    },

    {
      id: "ResolutionTime",
      name: (
        <VStack alignItems="stretch" gap="1">
          <Text>{t("overview.resolution_time")}</Text>
          <Text fontSize="xs" color="gray.500">
            {t("overview.working_hours_paren")}
          </Text>
        </VStack>
      ),
      props: {
        textAlign: "center",
      },
      render(item) {
        return (
          <Text fontWeight="medium">
            {item.resolution_time_during_minutes} {t("overview.min")}
          </Text>
        );
      },
    },

    {
      id: "ResponseTimeAfter",
      name: (
        <VStack alignItems="stretch" gap="1">
          <Text>{t("overview.response_time")}</Text>
          <Text fontSize="xs" color="gray.500">
            {t("overview.after_hours_paren")}
          </Text>
        </VStack>
      ),
      props: {
        textAlign: "center",
      },
      render(item) {
        return (
          <Text fontWeight="medium">
            {item.response_time_after_minutes} {t("overview.min")}
          </Text>
        );
      },
    },

    {
      id: "ResolutionTimeAfter",
      name: (
        <VStack alignItems="stretch" gap="1">
          <Text>{t("overview.resolution_time")}</Text>
          <Text fontSize="xs" color="gray.500">
            {t("overview.after_hours_paren")}
          </Text>
        </VStack>
      ),
      props: {
        textAlign: "center",
      },
      render(item) {
        return (
          <Text fontWeight="medium">
            {item.resolution_time_after_minutes} {t("overview.min")}
          </Text>
        );
      },
    },
    {
      id: "Actions",
      name: t("table.actions"),
      props: {
        textAlign: "right",
      },
      render(item) {
        return (
          <HStack justifyContent="flex-end" gap="2">
            <IconButton
              aria-label={t("overview.edit_sla")}
              size="xs"
              variant="ghost"
              onClick={() => handleEdit(item)}
            >
              <LuPencil />
            </IconButton>
            <IconButton
              aria-label={t("overview.delete_sla")}
              size="xs"
              variant="ghost"
              colorPalette="red"
              onClick={() => handleDeleteTrigger(item)}
            >
              <LuTrash2 />
            </IconButton>
          </HStack>
        );
      },
    },
  ];

  return (
    <>
      <BaseCard
        title={
          <HStack justifyContent="space-between" w="full" flexWrap="wrap">
            <HStack gap="4" flexWrap="wrap">
              <Text>{t("overview.sla_configuration")}</Text>
              <HStack fontSize="sm" fontWeight="lighter" color="gray.500">
                <Icon as={LuClock} />
                <Text>
                  {t("overview.working_hours")}:{" "}
                  {site?.working_hours_start || "08:00"} -{" "}
                  {site?.working_hours_end || "17:00"}
                </Text>
              </HStack>
            </HStack>
            {canEdit && (
              <Button size="xs" onClick={handleAdd}>
                <Icon as={LuPlus} />
                {t("overview.add_sla")}
              </Button>
            )}
          </HStack>
        }
      >
        <VStack pt="4" alignItems="stretch" gap="4">
          <BaseSelect
            options={departmentOptions}
            placeholder={t("overview.select_department")}
            label={t("overview.department")}
            value={departmentId ? [departmentId] : []}
            onValueChange={(val) => {
              setParams((prev: AxiosRequestConfig["params"]) => ({
                ...prev,
                page: 1,
                department_id: val.value[0],
              }));
            }}
          />
          {offerings && departmentOptions.length === 0 && (
            <Text fontSize="sm" color="gray.500">
              {t("overview.no_departments_offered")}
            </Text>
          )}

          <BaseTable
            hideSearch
            columns={canEdit ? columns : columns.filter(({ id }) => id !== "Actions")}
            items={SLAs}
            isLoading={isLoading}
            length={SLAsMeta?.total || 0}
            page={SLAsMeta?.current_page || 1}
            pageSize={SLAsMeta?.per_page || 10}
            onPageChange={(p) =>
              setParams((prev: AxiosRequestConfig["params"]) => ({
                ...prev,
                page: p,
              }))
            }
          />
        </VStack>
        <BaseAlert title={t("overview.notification_rules")} mt="6">
          <VStack alignItems="stretch" gap="2">
            <HStack>
              <Text fontWeight="bold" color="red.600">
                {t("overview.emergency")}:
              </Text>
              <Text fontSize="sm">{t("overview.emergency_desc")}</Text>
            </HStack>
            <HStack>
              <Text fontWeight="bold" color="orange.600">
                {t("overview.high")}:
              </Text>
              <Text fontSize="sm">{t("overview.high_desc")}</Text>
            </HStack>
            <HStack>
              <Text fontWeight="bold" color="yellow.600">
                {t("overview.medium")}:
              </Text>
              <Text fontSize="sm">{t("overview.medium_desc")}</Text>
            </HStack>
            <HStack>
              <Text fontWeight="bold" color="green.600">
                {t("overview.low")}:
              </Text>
              <Text fontSize="sm">{t("overview.low_desc")}</Text>
            </HStack>
          </VStack>
        </BaseAlert>
      </BaseCard>

      <SLAModal
        open={isModalOpen}
        onOpenChange={setIsModalOpen}
        siteId={site?.id || 0}
        selectedSLA={selectedSLA}
        defaultDepartmentId={departmentId}
        departmentOptions={slaDepartmentOptions(
          offerings,
          i18n.language,
          selectedSLA?.department_id
            ? { id: selectedSLA.department_id, name: selectedSLA.department?.name }
            : null,
        )}
      />

      <DeleteSLADialog
        open={isDeleteOpen}
        onOpenChange={setIsDeleteOpen}
        sla={slaToDelete}
      />
    </>
  );
}
