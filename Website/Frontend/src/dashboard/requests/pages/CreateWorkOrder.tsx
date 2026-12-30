import TopBar from "@/core/components/layout/pages/Topbar";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import { Button, Container, HStack, Icon, VStack } from "@chakra-ui/react";
import { LuArrowLeft } from "react-icons/lu";
import PriorityOptions from "../components/CreateWorkOrder/PriorityOptions";
import { useNavigate } from "react-router";
import AddPhoto from "../components/CreateWorkOrder/AddPhoto";
import { useTranslation } from "react-i18next";
import { FormProvider, useForm, type SubmitHandler } from "react-hook-form";
import type { CreateWorkOrderInputs } from "../types/requests.types";
import DetailInputs from "../components/CreateWorkOrder/DetailInputs";
import { useCreateWorkOrder } from "../hooks/requestsMutations";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";

export default function CreateWorkOrder() {
  const { t } = useTranslation("requests");
  const navigate = useNavigate();

  const methods = useForm<CreateWorkOrderInputs>({
    mode: "onSubmit",
    reValidateMode: "onChange",
    defaultValues: {
      sub_location: "",
      description: "",
    },
  });
  const {
    handleSubmit,
    formState: { isSubmitting },
  } = methods;

  const createWorkOrderMutation = useCreateWorkOrder();
  const onSubmit: SubmitHandler<CreateWorkOrderInputs> = async (data) => {
    createWorkOrderMutation.mutate(data);
  };

  return (
    <Container>
      <Button
        mt={3}
        onClick={() => navigate("/corrective-requests")}
        variant="plain"
      >
        <Icon as={LuArrowLeft} className="rtl-flip" size="md" />
        {t("corrective.create.header.back_button")}
      </Button>
      <TopBar
        title={t("corrective.create.header.title")}
        description={t("corrective.create.header.description")}
      ></TopBar>
      <FormProvider {...methods}>
        <form onSubmit={handleSubmit(onSubmit)}>
          <BaseCard>
            <VStack gap={4}>
              {/* Options selection */}
              <PriorityOptions />
              {/* Inputs: work order type  / description / building / floor / sub-location */}
              <DetailInputs />
              {/* Upload image */}
              <AddPhoto />
            </VStack>
            <HStack mt={6} justifyContent="center">
              <Button variant="outline" w="50%" onClick={() => navigate(-1)}>
                {t("corrective.create.form.cancel")}
              </Button>
              <Button w="50%" type="submit" disabled={isSubmitting}>
                {isSubmitting ? (
                  <BaseLoader />
                ) : (
                  t("corrective.create.form.submit")
                )}
              </Button>
            </HStack>
          </BaseCard>
        </form>
      </FormProvider>
    </Container>
  );
}
