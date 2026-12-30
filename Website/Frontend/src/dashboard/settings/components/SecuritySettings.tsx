import { useTranslation } from "react-i18next";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import { Button, HStack, Skeleton, VStack } from "@chakra-ui/react";
import { LuLock } from "react-icons/lu";
import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import { useEffect } from "react";
import { Controller, useForm, type SubmitHandler } from "react-hook-form";
import OrientationSwitch from "./OrientationSwitch";
import { useGetCompanyById } from "@/dashboard/companies/hooks/companiesQueries";
import { useEditCompany } from "@/dashboard/companies/hooks/companiesMutations";
import { usePermissions } from "@/core/hooks/usePermissions";

interface SecuritySettingsInputs {
  two_factor_required: boolean;
}

export default function SecuritySettings() {
  const { t } = useTranslation("settings");
  const { user } = useAuth();
  const { checkPermission } = usePermissions();

  const companyId = user?.data?.current_site?.company?.id;

  const { data: company, isLoading: isCompanyLoading } = useGetCompanyById(
    companyId || 0,
    {
      enabled: !!companyId && checkPermission("companies.view_list"),
    },
  );

  const companyData = company?.data?.data;

  const { mutate: updateCompany, isPending: isUpdating } = useEditCompany();

  const { control, handleSubmit, reset } = useForm<SecuritySettingsInputs>({
    defaultValues: {
      two_factor_required: false,
    },
  });

  useEffect(() => {
    if (!companyData) return;
    reset({
      two_factor_required: companyData.two_factor_required ?? false,
    });
  }, [companyData, reset]);

  const onSubmit: SubmitHandler<SecuritySettingsInputs> = (values) => {
    if (!companyId) return;
    updateCompany({
      id: companyId,
      two_factor_required: values.two_factor_required,
    });
  };

  return (
    <BaseCard
      title={
        <HStack>
          <LuLock />
          {t("security.title")}
        </HStack>
      }
      borderRadius="xl">
      {isCompanyLoading ? (
        <VStack pt={4} gap={4} align="stretch">
          <Skeleton h="56px" rounded="lg" />
          <Skeleton h="40px" w="140px" rounded="lg" />
        </VStack>
      ) : (
        <form onSubmit={handleSubmit(onSubmit)}>
          <VStack pt="4" gap="4" align="stretch">
            <Controller
              name="two_factor_required"
              control={control}
              render={({ field }) => (
                <OrientationSwitch
                  borderBottomWidth="0px"
                  title={t("security.two_factor")}
                  description={t("security.two_factor_desc")}
                  checked={field.value}
                  onToggle={field.onChange}
                  disabled={!companyId || isCompanyLoading}
                />
              )}
            />
            <Button
              type="submit"
              textTransform="capitalize"
              alignSelf="flex-start"
              loading={isUpdating}
              disabled={!companyId || isCompanyLoading}>
              {t("security.save")}
            </Button>
          </VStack>
        </form>
      )}
    </BaseCard>
  );
}
