import { TechnicianUnavailableAlert } from "@/core/components/ui/Alerts/TechnicianUnavailable";
import {
  Box,
  Button,
  Container,
  Flex,
  HStack,
  Icon,
  Text,
  VStack,
} from "@chakra-ui/react";
import { useNavigate, useParams } from "react-router";
import { useTranslation } from "react-i18next";
import { useGetCorrectiveRequest } from "../hooks/requestsQueries";
import { CorrectiveDetailsHeader } from "../components/CorrectiveDetails/CorrectiveDetailsHeader";
import { MainInfoSection } from "../components/CorrectiveDetails/MainInfoSection";
import { SLAPerformanceSection } from "../components/CorrectiveDetails/SLAPerformanceSection";
import { TimeTrackingSection } from "../components/CorrectiveDetails/TimeTrackingSection";
import { AfterImagesSection } from "../components/CorrectiveDetails/AfterImagesSection";
import WorkOrderPartsPanel from "@/dashboard/workOrderParts/WorkOrderPartsPanel";
import { StatusHistorySection } from "../components/CorrectiveDetails/StatusHistorySection";
import {
  useApproveAndClose,
  useStartWorkOrder,
} from "../hooks/requestsMutations";
import { LuArrowLeft, LuArrowRight, LuCircleCheck } from "react-icons/lu";

import DeleteRequest from "../components/CorrectiveDetails/DeleteRequest";
import CompletionNotes from "../components/CorrectiveDetails/CompletionNotes";
import { usePermissions } from "@/core/hooks/usePermissions";
import AuditTrail from "../components/CorrectiveDetails/AuditTrail";
import CompeleteCorrective from "../components/CompeleteCorrective";
import { FaPlay } from "react-icons/fa";
import LoadErrorState from "@/core/components/ui/emptyStats/LoadErrorState";
import BaseCard from "@/core/components/ui/cards/BaseCard";

export default function CorrectiveDetails() {
  const { checkPermission } = usePermissions();
  const canExecute = checkPermission("work_orders.execute");
  const { id } = useParams();
  const navigate = useNavigate();
  const { t, i18n } = useTranslation("requests");
  const currentLang = i18n.language as "en" | "ar";

  const { data: requestResponse, isLoading, error } = useGetCorrectiveRequest(
    id || "",
  );
  const request = requestResponse?.data;
  const status = request?.status;

  const isAssignedOrLater = status
    ? [1, 2, 3, 4, 5, 6, 7, 8, 9].includes(status)
    : false;

  const hasStartedOrLater = status
    ? [3, 4, 5, 6, 7, 8, 9].includes(status)
    : false;

  const isCompletedOrLater = status ? [6, 8].includes(status) : false;

  const isOpenOrder = status ? [2].includes(status) : false;

  const isInProgressOrder = status ? [7, 4].includes(status) : false;

  const { mutate: approveAndClose, isPending: isApproving } =
    useApproveAndClose();

  const { mutate: startWorkOrder, isPending: isStartingOrder } =
    useStartWorkOrder();

  // P1-32: an order in a department or site the user doesn't work in says so.
  if (error) {
    return <LoadErrorState error={error} record="work_order" onBack={() => navigate(-1)} />;
  }

  return (
    <Container>
      <HStack justifyContent="space-between" alignItems="center">
        <Button
          mt={3}
          onClick={() => navigate("/corrective-requests")}
          variant="plain">
          <Icon as={LuArrowLeft} className="rtl-flip" size="xs" />
          {t("corrective.create.header.back_button")}
        </Button>
        <HStack flexWrap="wrap" justifyContent="flex-end">
        {request && <DeleteRequest id={request.id} number={request.wo_number} />}
        {/* starting and finishing the work need work_orders.execute (as the server) */}
        {isInProgressOrder && canExecute && <CompeleteCorrective />}

        {isOpenOrder && canExecute && (
          <Button
            mt={3}
            size="sm"
            onClick={() => startWorkOrder(id || "")}
            loading={isStartingOrder}
            variant="solid">
            <Icon as={FaPlay} size="xs" />
            {t("corrective.details.actions.start_implement") ||
              "Start Implement"}
          </Button>
        )}
        </HStack>
      </HStack>
      <CorrectiveDetailsHeader request={request} isLoading={isLoading} />
      <VStack align="stretch" gap={6}>
        <TechnicianUnavailableAlert
          value={request?.technician_unavailable}
          onHold={status === 5}
        />
        <MainInfoSection
          request={request}
          isLoading={isLoading}
          id={id}
          currentLang={currentLang}
        />

        {request?.status === 6 && (
          <Flex justify="flex-end" mt={4} mb={10} gap={4} flexWrap="wrap">
            {checkPermission("corrective_requests.close") && (
              <Button
                colorPalette="green"
                loading={isApproving}
                onClick={() => id && approveAndClose(id)}
                flex="1 0 auto">
                <Icon as={LuCircleCheck} size="xs" />
                {t("corrective.details.actions.approve_and_close") ||
                  "Approve & Close"}
              </Button>
            )}
            {checkPermission("corrective_requests.assign") && (
              <>
                <Button
                  loading={isApproving}
                  flex="1 0 auto"
                  variant="outline"
                  onClick={() => navigate("re-assign")}>
                  <Icon as={LuArrowRight} className="rtl-flip" size="xs" />
                  {t("corrective.details.actions.reassign")}
                </Button>
                <Button
                  loading={isApproving}
                  flex="1 0 auto"
                  variant="outline"
                  onClick={() => navigate("assign")}>
                  <Icon as={LuArrowRight} className="rtl-flip" size="xs" />
                  {t("corrective.details.actions.reassign_different")}
                </Button>
              </>
            )}
          </Flex>
        )}

        {/* on hold: another technician can take the work (CC-25) */}
        {request?.status === 5 && checkPermission("corrective_requests.assign") && (
          <Button variant="outline" size="lg" onClick={() => navigate("assign")}>
            {request.technician_unavailable
              ? t("corrective.assign.assign_button")
              : t("corrective.details.actions.change_technician")}
            <Icon as={LuArrowRight} className="rtl-flip" size="xs" />
          </Button>
        )}
        {/* corrective description */}
        {
          <BaseCard title={t("corrective.details.work_order_description")}>
            <Box
              as="div"
              bg="gray.50"
              p={4}
              borderRadius="lg"
              border="1px solid"
              borderColor="gray.200">
              <Text textTransform="capitalize" fontSize="sm">
                {request?.description || "_ _ _"}
              </Text>
            </Box>
          </BaseCard>
        }

        {/* at every status (CC-36); shows nothing when the request has no pictures */}
        <AfterImagesSection request={request} isLoading={isLoading} />

        {isCompletedOrLater && (
          <SLAPerformanceSection request={request} isLoading={isLoading} />
        )}

        {hasStartedOrLater && (
          <TimeTrackingSection request={request} isLoading={isLoading} />
        )}

        {isAssignedOrLater && <StatusHistorySection request={request} />}

        {isCompletedOrLater && request && <CompletionNotes request={request} />}

        {hasStartedOrLater && request && (
          <WorkOrderPartsPanel workOrderId={request.id} workOrderStatus={request.status} />
        )}

        {isAssignedOrLater &&
          request &&
          request.system_logs &&
          request.system_logs.length > 0 && <AuditTrail request={request} />}
      </VStack>
    </Container>
  );
}
