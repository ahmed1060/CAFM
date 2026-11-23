import { useState } from "react";
import { Container, VStack, HStack, Button } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useNavigate } from "react-router-dom";
import TopBar from "@/core/components/layout/pages/Topbar";
import PPMPlanForm from "../components/createPlan/PPMPlanForm";

export default function AddPPMPlan() {
  const { t } = useTranslation("ppms");
  const navigate = useNavigate();
  const formId = "add-ppm-plan-form";
  const [isSubmitting, setIsSubmitting] = useState(false);

  const handleSuccess = () => {
    navigate("/ppms");
  };

  const handleCancel = () => {
    navigate("/ppms");
  };

  return (
    <Container fluid pb={10}>
      <VStack alignItems="stretch" gap={6}>
        <TopBar
          title={t("actions.add_plan")}
          description={t("actions.add_plan_description")}
        >
          <HStack gap={4}>
            <Button variant="outline" onClick={handleCancel} disabled={isSubmitting}>
              {t("actions.cancel")}
            </Button>
            <Button type="submit" form={formId} loading={isSubmitting}>
              {t("actions.create_plan")}
            </Button>
          </HStack>
        </TopBar>
        <PPMPlanForm
          formId={formId}
          onSuccess={handleSuccess}
          onLoadingChange={setIsSubmitting}
        />
      </VStack>
    </Container>
  );
}
