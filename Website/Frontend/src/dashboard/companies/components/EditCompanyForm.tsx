import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import {
  Box,
  GridItem,
  Heading,
  HStack,
  Input,
  SimpleGrid,
  Text,
  VStack,
} from "@chakra-ui/react";
import { Controller, useForm } from "react-hook-form";
import {
  companyIndustryOptions,
  companyTypeOptions,
} from "../utils/company.constants";
import { useTranslation } from "react-i18next";
import type { CompanyType } from "../types/companies.types";
import { Checkbox } from "@/core/components/ui/checkbox";
import { useAppDispatch } from "@/core/hooks/redux.hooks";
import { setIsSubmitting } from "@/core/store/slices/saveChangesSlice";
import { useEditCompany } from "../hooks/companiesMutations";
import { useMemo } from "react";
import { useGetAllUsers } from "@/dashboard/users/hooks/usersQueries";
import { useNavigate } from "react-router";

export default function EditCompanyForm({ company }: { company: CompanyType }) {
  const { t } = useTranslation(["companies", "validation"]);
  const dispatch = useAppDispatch();
  const { mutate } = useEditCompany();
  const navigate = useNavigate();

  const { data: adminsData, isLoading: isLoadingAdmins } = useGetAllUsers({
    role: "admin",
  });

  const adminOptions = useMemo(() => {
    return (adminsData?.data?.data || []).map((user) => ({
      label: user.full_name,
      value: String(user.id),
    }));
  }, [adminsData]);

  const {
    register,
    handleSubmit,
    control,
    formState: { errors },
  } = useForm({
    defaultValues: {
      name: company?.name,
      type: company?.type,
      industry: company?.industry,
      headquarters: company?.headquarters,
      contact_email: company?.contact_email,
      contact_phone: company?.contact_phone,
      admin_id: company?.admin_id ?? undefined,
      max_sites: company?.max_sites,
      max_assets: company?.max_assets,
      max_users: company?.max_users,
      enable_multi_site_management: company?.enable_multi_site_management,
      require_sla_configuration: company?.require_sla_configuration,
      enable_procurement_integration: company?.enable_procurement_integration,
    },
  });
  const translatedCompanyTypeOptions = useMemo(
    () =>
      companyTypeOptions.map((opt) => ({
        ...opt,
        label: t(("types." + opt.value) as any),
      })),
    [t],
  );

  const translatedCompanyIndustryOptions = useMemo(
    () =>
      companyIndustryOptions.map((opt) => ({
        ...opt,
        label: t(("industries." + opt.value) as any),
      })),
    [t],
  );

  const onSubmit = (data: any) => {
    dispatch(setIsSubmitting(true));
    mutate(
      { id: company?.id, ...data },
      {
        onSuccess: () => {
          dispatch(setIsSubmitting(false));
          navigate("/clients");
        },
        onError: () => {
          dispatch(setIsSubmitting(false));
        },
      },
    );
  };
  return (
    <form id="base-form" onSubmit={handleSubmit(onSubmit)}>
      <VStack alignItems="stretch" pt="4" gap="4">
        <BaseCard title={t("form_sections.basic_information")}>
          <SimpleGrid pt="4" columns={{ base: 1, lg: 2 }} gap="4">
            <GridItem>
              <BaseField
                label={t("table.company_name")}
                error={errors.name?.message}
                invalid={!!errors.name}>
                <Input
                  placeholder={t("table.company_name")}
                  {...register("name", {
                    required: t("validation:required"),
                  })}
                />
              </BaseField>
            </GridItem>
            <GridItem>
              <Controller
                control={control}
                name="type"
                rules={{ required: t("validation:required") }}
                render={({ field }) => (
                  <BaseField
                    label={t("table.type")}
                    error={errors.type?.message}
                    invalid={!!errors.type}>
                    <BaseSelect
                      options={translatedCompanyTypeOptions}
                      value={[field.value?.toString()]}
                      onValueChange={(e) => field.onChange(e.value[0])}
                    />
                  </BaseField>
                )}
              />
            </GridItem>
            <GridItem>
              <Controller
                control={control}
                name="industry"
                rules={{ required: t("validation:required") }}
                render={({ field }) => (
                  <BaseField
                    label={t("table.industry")}
                    error={errors.industry?.message}
                    invalid={!!errors.industry}>
                    <BaseSelect
                      options={translatedCompanyIndustryOptions}
                      placeholder={t("table.industry")}
                      value={[field.value?.toString()]}
                      onValueChange={(e) => field.onChange(e.value[0])}
                    />
                  </BaseField>
                )}
              />
            </GridItem>
            <GridItem>
              <BaseField
                label={t("table.headquarters")}
                error={errors.headquarters?.message}
                invalid={!!errors.headquarters}>
                <Input
                  placeholder={t("table.headquarters")}
                  {...register("headquarters", {
                    required: t("validation:required"),
                  })}
                />
              </BaseField>
            </GridItem>
            <GridItem>
              <BaseField
                label={t("table.contact_email")}
                error={errors.contact_email?.message}
                invalid={!!errors.contact_email}>
                <Input
                  placeholder={t("table.contact_email")}
                  type="email"
                  {...register("contact_email", {
                    required: t("validation:required"),
                    pattern: {
                      value: /^[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}$/i,
                      message: t("validation:invalid_email"),
                    },
                  })}
                />
              </BaseField>
            </GridItem>
            <GridItem>
              <BaseField
                label={t("table.contact_phone")}
                error={errors.contact_phone?.message}
                invalid={!!errors.contact_phone}>
                <Input
                  placeholder={t("table.contact_phone")}
                  {...register("contact_phone", {
                    required: t("validation:required"),
                  })}
                />
              </BaseField>
            </GridItem>

            <GridItem>
              <Controller
                control={control}
                name="admin_id"
                render={({ field }) => (
                  <BaseField
                    label={t("form.admin")}
                    error={errors.admin_id?.message}
                    invalid={!!errors.admin_id}>
                    <BaseSelect
                      options={adminOptions}
                      placeholder={t("form.admin_placeholder")}
                      loading={isLoadingAdmins}
                      value={field.value ? [field.value.toString()] : []}
                      onValueChange={(e) =>
                        field.onChange(
                          e.value[0] ? Number(e.value[0]) : undefined,
                        )
                      }
                    />
                  </BaseField>
                )}
              />
            </GridItem>
          </SimpleGrid>
        </BaseCard>

        <BaseCard title={t("form_sections.company_settings")}>
          <VStack alignItems="stretch" gap="4" pt="4">
            <HStack
              bg="bg.subtle"
              justifyContent="space-between"
              rounded="sm"
              p="4">
              <Box>
                <Heading size="md">{t("settings.multi_site.title")}</Heading>
                <Text fontSize="sm" color="gray.500">
                  {t("settings.multi_site.description")}
                </Text>
              </Box>
              <VStack>
                <Controller
                  control={control}
                  name="enable_multi_site_management"
                  render={({ field }) => (
                    <Checkbox
                      checked={field.value}
                      onCheckedChange={(e: any) =>
                        field.onChange(e.checked)
                      }></Checkbox>
                  )}
                />
              </VStack>
            </HStack>
            <HStack
              bg="bg.subtle"
              justifyContent="space-between"
              rounded="sm"
              p="4">
              <Box>
                <Heading size="md">{t("settings.sla.title")}</Heading>
                <Text fontSize="sm" color="gray.500">
                  {t("settings.sla.description")}
                </Text>
              </Box>
              <VStack>
                <Controller
                  control={control}
                  name="require_sla_configuration"
                  render={({ field }) => (
                    <Checkbox
                      checked={field.value}
                      onCheckedChange={(e: any) =>
                        field.onChange(e.checked)
                      }></Checkbox>
                  )}
                />
              </VStack>
            </HStack>
            <HStack
              bg="bg.subtle"
              justifyContent="space-between"
              rounded="sm"
              p="4">
              <Box>
                <Heading size="md">{t("settings.procurement.title")}</Heading>
                <Text fontSize="sm" color="gray.500">
                  {t("settings.procurement.description")}
                </Text>
              </Box>
              <VStack>
                <Controller
                  control={control}
                  name="enable_procurement_integration"
                  render={({ field }) => (
                    <Checkbox
                      checked={field.value}
                      onCheckedChange={(e: any) =>
                        field.onChange(e.checked)
                      }></Checkbox>
                  )}
                />
              </VStack>
            </HStack>
          </VStack>
        </BaseCard>
        <BaseCard
          title={t("form_sections.company_limitation")}
          description={t("form_sections.company_limitation_description")}>
          <SimpleGrid columns={{ base: 1, lg: 3 }} pt="4" gap="4">
            <GridItem>
              <BaseField
                label={t("table.max_sites")}
                error={errors.max_sites?.message}
                invalid={!!errors.max_sites}>
                <Input
                  type="number"
                  placeholder={t("table.max_sites")}
                  {...register("max_sites")}
                />
              </BaseField>
            </GridItem>

            <GridItem>
              <BaseField
                label={t("table.max_assets")}
                error={errors.max_assets?.message}
                invalid={!!errors.max_assets}>
                <Input
                  type="number"
                  placeholder={t("table.max_assets")}
                  {...register("max_assets")}
                />
              </BaseField>
            </GridItem>

            <GridItem>
              <BaseField
                label={t("table.max_users")}
                error={errors.max_users?.message}
                invalid={!!errors.max_users}>
                <Input
                  type="number"
                  placeholder={t("table.max_users")}
                  {...register("max_users")}
                />
              </BaseField>
            </GridItem>
          </SimpleGrid>
        </BaseCard>
      </VStack>
    </form>
  );
}
