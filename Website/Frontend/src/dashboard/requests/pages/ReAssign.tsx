import LoadErrorState from "@/core/components/ui/emptyStats/LoadErrorState";
import { useTranslation } from "react-i18next";
import TopBar from "@/core/components/layout/pages/Topbar";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import { Button, Field, HStack, Textarea, VStack } from "@chakra-ui/react";
import { useNavigate, useParams } from "react-router";
import { useReAssignTechnician } from "../hooks/requestsMutations";
import { useGetCorrectiveRequest } from "../hooks/requestsQueries";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { useForm } from "react-hook-form";

export default function ReAssign() {
  const { t } = useTranslation("requests");
  const { id } = useParams();
  const navigate = useNavigate();

  const { data: requestResponse, isLoading, error } = useGetCorrectiveRequest(
    id || "",
  );
  const request = requestResponse?.data;

  const {
    register,
    handleSubmit,
    formState: { isValid },
  } = useForm({
    defaultValues: {
      remarks: "",
    },
    mode: "onChange",
  });

  const { mutate: reAssignTechnician, isPending: isReAssigning } =
    useReAssignTechnician();
  const handleReAssign = (data: { remarks: string }) => {
    reAssignTechnician({
      requestId: id!,
      remarks: data.remarks,
    });
  };

  if (error && !requestResponse) return <LoadErrorState error={error} record="work_order" onBack={() => navigate("/corrective-requests")} />;

  return (
    <VStack align="start" m={6}>
      <TopBar
        title={t("corrective.reassign_same.title")}
        description={t("corrective.reassign_same.description", { number: request?.wo_number || "N/A" })}
        props={{ flexDir: { base: "column", md: "row" } }}
      />
      <BaseCard w="full">
        {isLoading ? (
          <BaseLoader />
        ) : (
          <form onSubmit={handleSubmit(handleReAssign)}>
            <HStack gap="10" width="full">
              <Field.Root required>
                <Field.Label>
                  {t("corrective.reassign_same.reason")} <Field.RequiredIndicator />
                </Field.Label>
                <Textarea
                  placeholder={t("corrective.reassign_same.placeholder")}
                  minH="200px"
                  resize="none"
                  {...register("remarks", {
                    required: true,
                  })}
                />
              </Field.Root>
            </HStack>
            <HStack mt={4} justifyContent="flex-end" gap={2} px={1}>
              <Button type="submit" loading={isReAssigning} disabled={!isValid}>
                {t("corrective.reassign_same.confirm")}
              </Button>
              <Button
                variant="outline"
                onClick={() => navigate(-1)}
                disabled={isReAssigning}
              >
                {t("translation:actions.cancel")}
              </Button>
            </HStack>
          </form>
        )}
      </BaseCard>
    </VStack>
  );
}
