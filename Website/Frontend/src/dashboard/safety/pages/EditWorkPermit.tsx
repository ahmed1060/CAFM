import { Container, VStack, HStack, Button } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useNavigate, useParams } from "react-router-dom";
import TopBar from "@/core/components/layout/pages/Topbar";
import WorkPermitForm from "../components/createWorkPermit/WorkPermitForm";
import { useUpdateWorkPermit } from "../hooks/safetyMutations";
import {  FaRegSave } from "react-icons/fa";

export default function EditWorkPermit() {
  const { t } = useTranslation("safety");
  const navigate = useNavigate();
  const { id } = useParams<{ id: string }>();
  const { isPending: isUpdating } = useUpdateWorkPermit(id!);
  const formId = "edit-work-permit-form";

  const handleSuccess = () => {
    navigate("/safety");
  };

  const handleCancel = () => {
    navigate(-1);
  };

  return (
    <Container fluid pb={10}>
      <VStack alignItems="stretch" gap={6}>
        <TopBar
          title={t("work_permit.details.actions.edit_checklist")}
          description={t("create_work_permit.description")}
          props={{ flexDirection: { base: "column", md: "row" } }}
        >
          <HStack gap={4}>
            <Button
              variant="outline"
              onClick={handleCancel}
              disabled={isUpdating}
            >
              {t("create_work_permit.actions.cancel")}
            </Button>
            <Button
              colorPalette="blue"
              type="submit"
              form={formId}
              colorScheme="brand"
              loading={isUpdating}
            >
              <FaRegSave />
              {t("edit_incident.actions.save") || "Save Changes"}
            </Button>
          </HStack>
        </TopBar>
        <WorkPermitForm id={id} formId={formId} onSuccess={handleSuccess} />
      </VStack>
    </Container>
  );
}
