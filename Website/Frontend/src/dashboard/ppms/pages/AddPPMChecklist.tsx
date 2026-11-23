import TopBar from "@/core/components/layout/pages/Topbar";
import { Button, Container, HStack, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useNavigate } from "react-router-dom";
import PPMChecklistForm from "../components/PPMChecklistForm";

export default function AddPPMChecklist() {
  const { t } = useTranslation("ppms");
  const navigate = useNavigate();
  const formId = "add-checklist";
  return (
    <Container>
      <TopBar
        title={t("add_checklist_header.title")}
        description={t("add_checklist_header.description")}
      >
        <HStack>
          <Button variant="outline" onClick={() => navigate(-1)}>
            {t("actions.cancel")}
          </Button>
          <Button type="submit" form={formId}>
            {t("actions.save")}
          </Button>
        </HStack>
      </TopBar>
      <VStack gap={4} alignItems="stretch">
        <PPMChecklistForm
          formId={formId}
          onSuccess={(checklistId) => {
            if (checklistId) {
              navigate(`/ppms/checklist/${checklistId}`);
            }
          }}
        />
      </VStack>
    </Container>
  );
}
