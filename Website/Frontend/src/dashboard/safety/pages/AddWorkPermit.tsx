import { Container, VStack, HStack, Button } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useNavigate } from "react-router-dom";
import TopBar from "@/core/components/layout/pages/Topbar";
import WorkPermitForm from "../components/createWorkPermit/WorkPermitForm";
import { useAddWorkPermit } from "../hooks/safetyMutations";

export default function AddWorkPermit() {
  const { t } = useTranslation("safety");
  const navigate = useNavigate();
  const { isPending: isAdding } = useAddWorkPermit();
  const formId = "add-work-permit-form";

  const handleSuccess = () => {
    navigate("/safety");
  };

  const handleCancel = () => {
    navigate("/safety");
  };

  return (
    <Container fluid pb={10}>
      <VStack alignItems="stretch" gap={6}>
        <TopBar
          title={t("create_work_permit.title")}
          description={t("create_work_permit.description")}
          props={{ flexDirection: { base: "column", md: "row" } }}
        >
          <HStack gap={4}>
            <Button
              variant="outline"
              onClick={handleCancel}
              disabled={isAdding}
            >
              {t("create_work_permit.actions.cancel")}
            </Button>
            <Button
              type="submit"
              form={formId}
              colorScheme="brand"
              loading={isAdding}
            >
              {t("create_work_permit.actions.create")}
            </Button>
          </HStack>
        </TopBar>
        <WorkPermitForm formId={formId} onSuccess={handleSuccess} />
      </VStack>
    </Container>
  );
}
