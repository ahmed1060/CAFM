import { formatDateTime } from "@/core/utils/dateTime";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import {
  Button,
  GridItem,
  Heading,
  Icon,
  SimpleGrid,
  VStack,
} from "@chakra-ui/react";
import { useState } from "react";
import { Link } from "react-router";
import { ChangeDepartmentDialog } from "./ChangeDepartmentDialog";
import { useTranslation } from "react-i18next";
import { DetailRow } from "./DetailRow";
import type { CorrectiveRequestType } from "../../types/requests.types";
import { localizedName } from "../../hooks/departmentOptionsQuery";
import { LuArrowRight } from "react-icons/lu";
import { usePermissions } from "@/core/hooks/usePermissions";
import RequestMachineRow from "@/dashboard/assets/industrial/RequestMachineRow";
import { useEnumLabel } from "@/core/hooks/useEnumLabels";

interface MainInfoSectionProps {
  request?: CorrectiveRequestType;
  isLoading: boolean;
  id?: string;
  currentLang: "en" | "ar";
}

export const MainInfoSection = ({
  request,
  isLoading,
  id,
  currentLang,
}: MainInfoSectionProps) => {
  const { checkPermission } = usePermissions();
  const { t } = useTranslation("requests");
  const enumLabel = useEnumLabel();
  const [isChangingDepartment, setIsChangingDepartment] = useState(false);
  return (
    <BaseCard>
      <SimpleGrid columns={{ base: 1, md: 2 }} gap={10}>
        <GridItem>
          <VStack alignItems="stretch" gap="4">
            <Heading size="md">{t("corrective.details.request_details")}</Heading>
            <VStack alignItems="stretch" gap="3">
              {/* The department is the type, with its category (P1-31, contract C3);
                  older records show their type. */}
              <DetailRow
                label={t("corrective.create.form.department")}
                value={
                  request?.department
                    ? localizedName(request.department.name, currentLang)
                    : enumLabel("service_type", request?.service_type, "- - -")
                }
                isLoading={isLoading}
              />
              {request?.department_category && (
                <DetailRow
                  label={t("corrective.create.form.category")}
                  value={localizedName(request.department_category.name, currentLang)}
                  isLoading={isLoading}
                />
              )}
              <DetailRow
                label={t("corrective.create.form.building")}
                value={
                  request?.building?.name[currentLang] ||
                  request?.building?.name["en"] ||
                  "- - -"
                }
                isLoading={isLoading}
              />
              <DetailRow
                label={t("corrective.create.form.floor")}
                value={request?.floor?.name || "- - -"}
                isLoading={isLoading}
              />

              <DetailRow
                label={t("corrective.create.form.unit")}
                value={
                  request?.unit?.name[currentLang] ||
                  request?.unit?.name["en"] ||
                  "- - -"
                }
                isLoading={isLoading}
              />

              <DetailRow
                label={t("corrective.create.form.sub_location")}
                value={request?.sub_location || "- - -"}
                isLoading={isLoading}
              />
            </VStack>
          </VStack>
        </GridItem>

        <GridItem>
          <VStack alignItems="stretch" gap="4">
            <Heading size="md">{t("corrective.details.assignment_timeline")}</Heading>
            <VStack alignItems="stretch" gap="3">
              <DetailRow
                label={t("corrective.table.reported_by")}
                value={request?.reportedBy?.full_name}
                isLoading={isLoading}
              />
              {/* V7 / CAFM Industrial (S2): the machine, with the staff correction */}
              {!isLoading && (
                <RequestMachineRow
                  requestId={request?.id ?? id ?? ""}
                  siteId={request?.site_id}
                  status={request?.status}
                  asset={request?.asset}
                  machineSource={(request as { machine_source?: number | null } | undefined)?.machine_source}
                  machineNote={(request as { machine_note?: string | null } | undefined)?.machine_note}
                />
              )}
              <DetailRow
                label={t("corrective.table.assigned_to")}
                value={request?.assignedTo?.full_name || t("corrective.details.not_assigned")}
                isLoading={isLoading}
              />
              <DetailRow
                label={t("corrective.table.time")}
                value={
                  request?.created_at
                    ? formatDateTime(request.created_at)
                    : undefined
                }
                isLoading={isLoading}
              />
              <DetailRow
                label={t("corrective.table.status")}
                value={
                  request?.status
                    ? t(`corrective.statuses.${request.status}`, { defaultValue: enumLabel("work_order_status", request.status) })
                    : undefined
                }
                isLoading={isLoading}
              />
            </VStack>
          </VStack>
        </GridItem>

        {request?.status === 1 &&
          !request.assignedTo &&
          checkPermission("corrective_requests.edit") && (
            <GridItem colSpan={{ base: 1, md: 2 }}>
              <Button w="full" size="lg" variant="outline" onClick={() => setIsChangingDepartment(true)}>
                {t("corrective.details.change_department.title")}
              </Button>
              {isChangingDepartment && (
                <ChangeDepartmentDialog
                  request={request}
                  onClose={() => setIsChangingDepartment(false)}
                />
              )}
            </GridItem>
          )}

        {request?.status === 1 &&
          checkPermission("corrective_requests.assign") && (
            <GridItem colSpan={{ base: 1, md: 2 }}>
              <Button asChild w="full" size="lg" colorPalette="brand"><Link to={`/corrective-requests/${id}/assign`}>
                  {t("corrective.assign.assign_button")}
                  <Icon as={LuArrowRight} className="rtl-flip" size="xs" />
                </Link></Button>
            </GridItem>
          )}
      </SimpleGrid>
    </BaseCard>
  );
};
