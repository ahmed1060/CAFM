import TopBar from "@/core/components/layout/pages/Topbar";
import { Button, Container, HStack, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useNavigate, useParams } from "react-router-dom";
import PPMChecklistForm from "../components/PPMChecklistForm";

export default function EditPPMChecklist() {
  const { id } = useParams();
  const navigate = useNavigate();
  const { t } = useTranslation("ppms");
  const formId = "edit-checklist";

  return (
    <Container fluid>
      <TopBar
        title={t("edit_checklist_header.title")}
        description={t("edit_checklist_header.description")}
        props={{ flexDirection: { base: "column", md: "row" } }}
      >
        <HStack>
          <Button
            variant="outline"
            onClick={() => navigate(`/ppms/checklist/${id}`)}
          >
            {t("actions.cancel")}
          </Button>
          <Button type="submit" form={formId}>
            {t("actions.save_changes")}
          </Button>
        </HStack>
      </TopBar>
      <VStack gap={4} alignItems="stretch">
        <PPMChecklistForm
          id={id}
          formId={formId}
          onSuccess={(checklistId) =>
            navigate(`/ppms/checklist/${checklistId || id}`)
          }
        />
      </VStack>
    </Container>
  );
}
