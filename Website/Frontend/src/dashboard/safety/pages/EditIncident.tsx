import { Container, VStack, HStack, Button } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useNavigate, useParams } from "react-router-dom";
import TopBar from "@/core/components/layout/pages/Topbar";
import IncidentForm from "../components/reportIncident/IncidentForm";
import { useUpdateIncident } from "../hooks/safetyMutations";
import { FaRegSave } from "react-icons/fa";

export default function EditIncident() {
  const { t } = useTranslation("safety");
  const navigate = useNavigate();
  const { id } = useParams<{ id: string }>();
  const { isPending: isUpdating } = useUpdateIncident(id!);
  const formId = "edit-incident-form";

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
          title={t("edit_incident.title") || "Edit Incident"}
          description={
            t("edit_incident.description") ||
            "Update incident details and evidence"
          }
          props={{ flexDirection: { base: "column", md: "row" } }}
        >
          <HStack gap={4}>
            <Button
              variant="outline"
              onClick={handleCancel}
              disabled={isUpdating}
            >
              {t("report_incident.actions.cancel")}
            </Button>
            <Button
              colorPalette="blue"
              type="submit"
              form={formId}
              colorScheme="blue"
              loading={isUpdating}
            >
              <FaRegSave />

              {t("edit_incident.actions.save") || "Save Changes"}
            </Button>
          </HStack>
        </TopBar>
        <IncidentForm
          formId={formId}
          onSuccess={handleSuccess}
          id={id}
          showStatus
        />
      </VStack>
    </Container>
  );
}
