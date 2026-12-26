import { TechnicianUnavailableAlert } from "@/core/components/ui/Alerts/TechnicianUnavailable";
import {
  Button,
  Container,
  VStack,
  Grid,
  Box,
  HStack,
  Text,
  Icon,
  Badge,
} from "@chakra-ui/react";
import { IoArrowBack } from "react-icons/io5";
import { Link, useNavigate, useParams } from "react-router";
import { useTranslation } from "react-i18next";
import { useGetOpenPPM } from "../hooks/ppmsQueries";
import { LuExternalLink, LuPackage, LuShoppingCart } from "react-icons/lu";
import { usePermissions } from "@/core/hooks/usePermissions";
import ProgressChecking from "../components/openPPMsView/ProgressChecking";
import PPMChecklist from "../components/openPPMsView/PPMChecklist";
import WorkOrderPartsPanel from "@/dashboard/workOrderParts/WorkOrderPartsPanel";
import AssetInformation from "../components/openPPMsView/AssetInformation";
import ScheduleInformation from "../components/openPPMsView/ScheduleInformation";
import PPMTopbar from "../components/openPPMsView/PPMTopbar";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import LoadErrorState from "@/core/components/ui/emptyStats/LoadErrorState";
import FinshOpenPPM from "../components/FinshOpenPPM";
import PpmHoldCard from "../components/openPPMsView/PpmHoldCard";
import PpmHoldDialog from "../components/openPPMsView/PpmHoldDialog";
import { usePpmHoldAction } from "../hooks/ppmsMutations";
import { useState } from "react";

export default function OpenPPMView() {
  const { checkPermission } = usePermissions();
  const navigate = useNavigate();
  const { id } = useParams();
  const { t } = useTranslation("ppms");

  const { data: ppmData, isLoading: isLoadingPPM, error } = useGetOpenPPM(Number(id));
  const isAssigned = !(ppmData?.data?.data?.status === 1);
  const ppm = ppmData?.data?.data;
  const isAssignedStatus = ppm?.status === 2;
  const isCompleteTasks =
    ppm?.checklist_progress.required_completed ===
    ppm?.checklist_progress.required_items;
  // assign expiered (estimated time allocated for the technician has elapsed expire)
  const assignAvalibality = ppm?.schedule?.can_assign;
  // CC-23: hold an assigned PPM from the web too. CC-24: resume has its own permission.
  const [openHold, setOpenHold] = useState(false);
  const { mutate: holdAction, isPending: isResuming } = usePpmHoldAction(Number(id));
  const canExecute = checkPermission("work_orders.execute");
  const canHold = canExecute && [2, 3, 4].includes(ppm?.status ?? 0);
  const canResume =
    checkPermission("work_orders.resume") && ppm?.status === 5 && !ppm.technician_unavailable;
  // CC-28: on hold, another technician can take the PPM; it stays on hold.
  const canChangeTechnician = isAssigned && ppm?.status === 5;

  // P1-32: an order in a department or site the user doesn't work in says so.
  if (error) {
    return <LoadErrorState error={error} record="work_order" onBack={() => navigate("/open-ppms")} />;
  }


  return (
    <Container fluid pb={10} py={4} userSelect={"none"}>
      <HStack justify="space-between" w="full" flexWrap="wrap">
        <Button
          size={"sm"}
          variant={"outline"}
          onClick={() => navigate("/open-ppms")}>
          <IoArrowBack className="rtl-flip" />
          {t("view.back_to_open_ppms")}
        </Button>
        {!isLoadingPPM && (
          <HStack gap={2}>
            {checkPermission("work_orders.assign") && (!isAssigned || canChangeTechnician) && (
              <Button asChild
                  disabled={!assignAvalibality}
                  loading={isLoadingPPM}
                  size={"sm"}
                  colorPalette="brand"><Link to={`/open-ppms/assign/${id}`}>
                  {canChangeTechnician && ppm?.assigned_to_user
                    ? t("view.change_technician")
                    : t("view.assign_button")}
                </Link></Button>
            )}

            {isAssignedStatus && !isCompleteTasks && (
              <Button asChild size={"sm"} colorPalette="green"><Link to={`/open-ppms/${id}/complete-tasks`}>
                  {t("view.complete_tasks") || "Complete Tasks"}
                </Link></Button>
            )}

            {isAssignedStatus && isCompleteTasks && <FinshOpenPPM />}

            {canHold && (
              <Button size={"sm"} variant="outline" colorPalette="purple" onClick={() => setOpenHold(true)}>
                {t("hold.actions.hold")}
              </Button>
            )}
            {canResume && (
              <Button size={"sm"} colorPalette="blue" loading={isResuming} onClick={() => holdAction({ action: "resume" })}>
                {t("hold.actions.resume")}
              </Button>
            )}
          </HStack>
        )}
      </HStack>
      <PPMTopbar />
      {ppm?.technician_unavailable && (
        <Box mb={4}>
          <TechnicianUnavailableAlert value={ppm.technician_unavailable} onHold={ppm.status === 5} />
        </Box>
      )}
      <PpmHoldDialog ppmId={Number(id)} open={openHold} onClose={() => setOpenHold(false)} />

      <Grid templateColumns={{ base: "1fr", lg: "2fr 1fr" }} gap={6}>
        <Box>
          <VStack alignItems={"start"} gap={4}>
            <ProgressChecking />
            <PPMChecklist />
            {/* V7 S3: one spare-parts panel (was SpareParts, used parts only) */}
            <WorkOrderPartsPanel key={id} workOrderId={id ?? ""} workOrderStatus={ppm?.status} />
          </VStack>
        </Box>
        <Box spaceY={4}>
          <PpmHoldCard />

          <AssetInformation />

          <ScheduleInformation />

          {/* Links to Spare Parts PO */}
          <BaseCard rounded="xl" overflow="hidden" alignItems="start">
            <Box py={2}>
              <Badge
                gap={2}
                px={2}
                py={1}
                mb={2}
                rounded="lg"
                fontSize="sm"
                bg="green.200"
                color="green.700">
                <Icon as={LuPackage} boxSize={4} />
                <Text
                  fontWeight="semibold"
                  letterSpacing="wide"
                  textTransform="uppercase">
                  {t("view.purchase_spare_parts_external")}
                </Text>
              </Badge>
            </Box>

            <VStack align="stretch" gap={4}>
              <HStack gap={3} align="start">
                <Box flexShrink={0} bg="brand.50" rounded="lg" p={2.5}>
                  <Icon as={LuShoppingCart} color="brand.700" boxSize={5} />
                </Box>
                <Text fontSize="sm" color="gray.600" lineHeight="tall">
                  {t("view.purchase_spare_parts_desc")}
                </Text>
              </HStack>

              <a
                href="https://forms.office.com/Pages/ResponsePage.aspx?id=-FXPPkYhxEKsnFCtHEOLUcrdeMB5x5JMvC_LttoT5qBUNlFIQURUODU0UlJSNTFLWUpKN1BFSElKVi4u"
                target="_blank"
                rel="noopener noreferrer"
                style={{ width: "100%", textDecoration: "none" }}>
                <Button colorPalette="brand" size="sm" w="full" gap={2}>
                  <Icon as={LuExternalLink} boxSize={3.5} />
                  {t("view.purchase_button")}
                </Button>
              </a>
            </VStack>
          </BaseCard>
        </Box>
      </Grid>
    </Container>
  );
}
