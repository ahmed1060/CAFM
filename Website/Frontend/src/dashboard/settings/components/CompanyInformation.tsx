import { useTranslation } from "react-i18next";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseField from "@/core/components/ui/form/BaseField";
import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import { useEditCompany } from "@/dashboard/companies/hooks/companiesMutations";
import { useGetCompanyById } from "@/dashboard/companies/hooks/companiesQueries";
import { Button, HStack, Input, Skeleton, VStack } from "@chakra-ui/react";
import { useEffect } from "react";
import { useForm, type SubmitHandler } from "react-hook-form";
import { LuBuilding2 } from "react-icons/lu";

export default function CompanyInformation() {
  const { t } = useTranslation("settings");
  interface CompanyInformationInputs {
    name: string;
    contact_email: string;
    contact_phone: string;
    procurement_email: string;
    backoffice_email: string;
  }

  const { user } = useAuth();
  const companyId = user?.data?.current_site?.company?.id;

  const { data: company, isLoading: isCompanyLoading } =
    useGetCompanyById(companyId || 0);
  const companyData = company?.data?.data;

  const { mutate: updateCompany, isPending: isUpdating } = useEditCompany();

  const {
    reset,
    register,
    handleSubmit,
    formState: { errors },
  } = useForm<CompanyInformationInputs>({
    defaultValues: {
      name: "",
      contact_email: "",
      contact_phone: "",
      procurement_email: "",
      backoffice_email: "",
    },
  });

  useEffect(() => {
    if (!companyData) return; 
    reset({
      name: companyData.name ?? "",
      contact_email: companyData.contact_email ?? "",
      contact_phone: companyData.contact_phone ?? "",
      procurement_email: companyData.procurement_email ?? "",
      backoffice_email: companyData.backoffice_email ?? "",
    });
  }, [companyData, reset]); 

  const onSubmit: SubmitHandler<CompanyInformationInputs> = (data) => {
    if (!companyId) return; 
    updateCompany({
      id: companyId,
      ...data,
    });
  };

  return (
    <BaseCard
      title={
        <HStack>
          <LuBuilding2 />
          {t("company_info.title")}
        </HStack>
      }
      borderRadius="xl"
    >
      {isCompanyLoading ? (
        <VStack pt={4} gap={4}>
          {[1, 2, 3].map((i) => (
            <Skeleton key={i} h="40px" w="full" rounded="lg" />
          ))}
        </VStack>
      ) : (
        <form onSubmit={handleSubmit(onSubmit)}>
          <VStack pt="4">
            <HStack w="100%" gap="5">
              <BaseField
                error={errors.name?.message} 
                invalid={!!errors.name?.message}
                label={t("company_info.name")}
              >
                <Input
                  borderRadius="lg"
                  variant="subtle"
                  type="text"
                  {...register("name", {
                    required: t("translation:form.required"),
                  })}
                />
              </BaseField>
              <BaseField
                error={errors.contact_email?.message} 
                invalid={!!errors.contact_email?.message}
                label={t("company_info.email")}
              >
                <Input
                  borderRadius="lg"
                  type="email"
                  variant="subtle"
                  {...register("contact_email", {
                    required: t("translation:form.required"),
                  })}
                />
              </BaseField>
            </HStack>

            <HStack w="100%" gap="5">
              <BaseField
                error={errors.procurement_email?.message} 
                invalid={!!errors.procurement_email?.message}
                label={t("company_info.procurement_email")}
              >
                <Input
                  borderRadius="lg"
                  variant="subtle"
                  type="email"
                  {...register("procurement_email", {
                    required: t("translation:form.required"),
                  })}
                />
              </BaseField>
              <BaseField
                error={errors.backoffice_email?.message} 
                invalid={!!errors.backoffice_email?.message}
                label={t("company_info.backoffice_email")}
              >
                <Input
                  borderRadius="lg"
                  variant="subtle"
                  type="email"
                  {...register("backoffice_email", {
                    required: t("translation:form.required"),
                  })}
                />
              </BaseField>
            </HStack>

            <HStack w="100%" gap="5" alignItems="start">
              <BaseField
                error={errors.contact_phone?.message}
                invalid={!!errors.contact_phone?.message}
                label={t("company_info.phone")}
              >
                <Input
                  borderRadius="lg"
                  variant="subtle"
                  type="tel"
                  {...register("contact_phone", {
                    required: t("translation:form.required"),
                  })}
                />
              </BaseField>
              <Button
                transform="translateY(20px)"
                w="50%"
                type="submit"
                alignSelf="flex-start"
                mt="2"
                loading={isUpdating}
                disabled={!companyId}
              >
                {t("company_info.save")}
              </Button>
            </HStack>
          </VStack>
        </form>
      )}
    </BaseCard>
  );
}