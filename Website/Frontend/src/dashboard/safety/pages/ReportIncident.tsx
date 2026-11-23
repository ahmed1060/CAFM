import { Container, VStack, HStack, Button } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useNavigate } from "react-router-dom";
import TopBar from "@/core/components/layout/pages/Topbar";
import IncidentForm from "../components/reportIncident/IncidentForm";
import { useReportIncident } from "../hooks/safetyMutations";

export default function ReportIncident() {
  const { t } = useTranslation("safety");
  const navigate = useNavigate();
  const { isPending: isReporting } = useReportIncident();
  const formId = "report-incident-form";

  const handleSuccess = () => {
    navigate("/safety/incidents");
  };

  const handleCancel = () => {
    navigate(-1);
  };

  return (
    <Container fluid pb={10}>
      <VStack alignItems="stretch" gap={6}>
        <TopBar
          title={t("report_incident.title")}
          description={t("report_incident.description")}
          props={{ flexDirection: { base: "column", md: "row" } }}>
          <HStack gap={4}>
            <Button
              variant="outline"
              onClick={handleCancel}
              disabled={isReporting}>
              {t("report_incident.actions.cancel")}
            </Button>
            <Button
              type="submit"
              form={formId}
              colorScheme="red"
              loading={isReporting}>
              {t("report_incident.actions.submit")}
            </Button>
          </HStack>
        </TopBar>
        <IncidentForm formId={formId} onSuccess={handleSuccess} />
      </VStack>
    </Container>
  );
}
