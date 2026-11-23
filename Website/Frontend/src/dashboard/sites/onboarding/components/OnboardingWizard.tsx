import { useState } from "react";
import { useTranslation } from "react-i18next";
import { VStack, Box, Heading, Text, Button, Group } from "@chakra-ui/react";
import AssetStructureStep from "./steps/AssetStructureStep";
import BuildingsFloorsStep from "./steps/BuildingsFloorsStep";
import AssetsStep from "./steps/AssetsStep";
import PpmChecklistsStep from "./steps/PpmChecklistsStep";
import PpmPlansStep from "./steps/PpmPlansStep";
import WorkPermitsStep from "./steps/WorkPermitsStep";
import UsersStep from "./steps/UsersStep";
import { useNavigate, useParams } from "react-router";
import CustomSteps from "./CustomSteps";
import { useUpdateSite } from "../../hooks/sitesMutations";
import {
  LuNetwork,
  LuBuilding,
  LuCloudUpload,
  LuClipboardList,
  LuCalendarClock,
  LuFileCheck,
  LuUsers,
} from "react-icons/lu";

export default function OnboardingWizard() {
  const { t } = useTranslation("onboarding");
  const { id: siteId } = useParams();
  const [step, setStep] = useState(0);
  const navigate = useNavigate();
  const { mutate: updateSite, isPending: isFinishing } = useUpdateSite(
    siteId || "",
  );
  const steps = [
    {
      title: t("steps.asset_structure"),
      description: t("steps.asset_structure_desc"),
      icon: LuNetwork,
      Component: () => <AssetStructureStep onUpdate={() => {}} />,
    },
    {
      title: t("steps.buildings_floors"),
      description: t("steps.buildings_floors_desc"),
      icon: LuBuilding,
      Component: () => <BuildingsFloorsStep />,
    },
    {
      title: t("steps.assets"),
      description: t("steps.assets_desc"),
      icon: LuCloudUpload,
      Component: () => <AssetsStep onUpdate={() => {}} />,
    },
    {
      title: t("steps.checklists"),
      description: t("steps.checklists_desc"),
      icon: LuClipboardList,
      Component: () => <PpmChecklistsStep onUpdate={() => {}} />,
    },
    {
      title: t("steps.plans"),
      description: t("steps.plans_desc"),
      icon: LuCalendarClock,
      Component: () => <PpmPlansStep onUpdate={() => {}} />,
    },
    {
      title: t("steps.work_permits"),
      description: t("steps.work_permits_desc"),
      icon: LuFileCheck,
      Component: () => <WorkPermitsStep onUpdate={() => {}} />,
    },
    {
      title: t("steps.users"),
      description: t("steps.users_desc"),
      icon: LuUsers,
      Component: () => <UsersStep onUpdate={() => {}} />,
    },
  ];

  const currentStepItem = steps[step];

  return (
    <VStack gap={10} alignItems="stretch">
      <CustomSteps steps={steps} currentStep={step} onStepChange={setStep} />

      <Box
        bg="white"
        p={10}
        borderRadius="2xl"
        shadow="xl"
        border="1px solid"
        borderColor="gray.100"
      >
        <VStack gap={8} alignItems="stretch">
          <Box mb={4}>
            <Heading size="xl" mb={2} color="gray.800">
              {currentStepItem.title}
            </Heading>
            <Text color="gray.500" fontSize="md">
              {currentStepItem.description}
            </Text>
          </Box>

          <currentStepItem.Component />

          <Group justify="space-between" mt={4}>
            <Button
              variant="outline"
              onClick={() => setStep(Math.max(0, step - 1))}
              disabled={step === 0}
              px={8}
            >
              {t("actions.prev")}
            </Button>
            <Button
              colorPalette="teal"
              loading={isFinishing}
              onClick={() => {
                if (step < steps.length - 1) {
                  setStep(step + 1);
                } else {
                  updateSite(
                    { status: 1 },
                    {
                      onSuccess: () => {
                        navigate(`/sites/${siteId}`);
                      },
                    },
                  );
                }
              }}
              px={8}
            >
              {step === steps.length - 1
                ? t("actions.finish")
                : t("actions.next")}
            </Button>
          </Group>
        </VStack>
      </Box>
    </VStack>
  );
}
