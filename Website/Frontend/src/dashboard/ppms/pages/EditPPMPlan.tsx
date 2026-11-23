import { useState } from "react";
import { Container, VStack, HStack, Button } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useNavigate, useParams } from "react-router-dom";
import TopBar from "@/core/components/layout/pages/Topbar";
import PPMPlanForm from "../components/createPlan/PPMPlanForm";

export default function EditPPMPlan() {
  const { t } = useTranslation("ppms");
  const navigate = useNavigate();
  const { id } = useParams();
  const formId = "edit-ppm-plan-form";
  const [isSubmitting, setIsSubmitting] = useState(false);

  const handleSuccess = () => {
    navigate("/ppms");
  };

  const handleCancel = () => {
    navigate(`/ppms/${id}`);
  };

  return (
    <Container fluid pb={10}>
      <VStack alignItems="stretch" gap={6}>
        <TopBar
          title={t("actions.edit_plan")}
          description={t("actions.edit_plan_description")}
          props={{ flexDirection: { base: "column", md: "row" } }}
        >
          <HStack gap={4}>
            <Button variant="outline" onClick={handleCancel} disabled={isSubmitting}>
              {t("actions.cancel")}
            </Button>
            <Button type="submit" form={formId} loading={isSubmitting}>
              {t("actions.save_changes")}
            </Button>
          </HStack>
        </TopBar>
        <PPMPlanForm
          id={id}
          formId={formId}
          onSuccess={handleSuccess}
          onLoadingChange={setIsSubmitting}
        />
      </VStack>
    </Container>
  );
}
