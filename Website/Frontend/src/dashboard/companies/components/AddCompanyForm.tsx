import { useTranslation } from "react-i18next";
import { useForm, Controller } from "react-hook-form";
import {
  Button,
  Input,
  VStack,
  SimpleGrid,
  GridItem,
  HStack,
} from "@chakra-ui/react";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { Checkbox } from "../../../core/components/ui/checkbox";
import {
  companyIndustryOptions,
  companyTypeOptions,
} from "../utils/company.constants";
import { useAddCompany } from "../hooks/companiesMutations";
import { useGetAllUsers } from "@/dashboard/users/hooks/usersQueries";
import { useMemo } from "react";

interface AddCompanyFormProps {
  onSuccess?: (company: string) => void;
  onCancel?: () => void;
  hideCancel?: boolean;
}

export default function AddCompanyForm({
  onSuccess,
  onCancel,
  hideCancel,
}: AddCompanyFormProps) {
  const { t } = useTranslation(["companies", "validation", "translation"]);
  const { mutate, isPending } = useAddCompany();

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
      name: "",
      type: "",
      industry: "",
      headquarters: "",
      contact_email: "",
      contact_phone: "",
      admin_id: undefined,
      max_sites: "",
      max_assets: "",
      max_users: "",
      enable_multi_site_management: false,
      require_sla_configuration: false,
      enable_procurement_integration: false,
    },
  });

  const onSubmit = (data: any) => {
    mutate(data, {
      onSuccess: (company: any) => {
        onSuccess?.(company?.data?.data?.id);
      },
    });
  };

  return (
    <form onSubmit={handleSubmit(onSubmit)}>
      <VStack gap={4} alignItems="stretch">
        <SimpleGrid columns={{ base: 1, md: 2 }} gap={4}>
          <GridItem>
            {/* Name */}
            <BaseField
              label={t("table.company_name") + " *"}
              error={errors.name?.message}
              invalid={!!errors.name}>
              <Input
                placeholder={t("table.company_name")}
                {...register("name", { required: t("validation:required") })}
              />
            </BaseField>
          </GridItem>

          <GridItem>
            {/* Company type */}
            <Controller
              control={control}
              name="type"
              rules={{ required: t("validation:required") }}
              render={({ field }) => (
                <BaseField
                  label={t("table.type") + " *"}
                  error={errors.type?.message}
                  invalid={!!errors.type}>
                  <BaseSelect
                    options={companyTypeOptions.map((opt) => ({
                      ...opt,
                      label: t(("types." + opt.value) as any),
                    }))}
                    placeholder={t("table.type")}
                    value={[field.value]}
                    onValueChange={(e) => field.onChange(e.value[0])}
                  />
                </BaseField>
              )}
            />
          </GridItem>

          <GridItem>
            {/* Industry */}
            <Controller
              control={control}
              name="industry"
              rules={{ required: t("validation:required") }}
              render={({ field }) => (
                <BaseField
                  label={t("table.industry") + " *"}
                  error={errors.industry?.message}
                  invalid={!!errors.industry}>
                  <BaseSelect
                    options={companyIndustryOptions.map((opt) => ({
                      ...opt,
                      label: t(("industries." + opt.value) as any),
                    }))}
                    placeholder={t("table.industry")}
                    value={[field.value]}
                    onValueChange={(e) => field.onChange(e.value[0])}
                  />
                </BaseField>
              )}
            />
          </GridItem>

          <GridItem>
            {/* Headquarters */}
            <BaseField
              label={t("table.headquarters")}
              error={errors.headquarters?.message}
              invalid={!!errors.headquarters}>
              <Input
                placeholder={t("table.headquarters")}
                {...register("headquarters")}
              />
            </BaseField>
          </GridItem>

          <GridItem>
            {/* Email */}
            <BaseField
              label={t("table.contact_email") + " *"}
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
          {/* Phone */}
          <GridItem>
            <BaseField
              label={t("table.contact_phone")}
              error={errors.contact_phone?.message}
              invalid={!!errors.contact_phone}>
              <Input
                placeholder={t("table.contact_phone")}
                {...register("contact_phone")}
              />
            </BaseField>
          </GridItem>

          <GridItem>
            <Controller
              control={control}
              name="admin_id"
              render={({ field }) => (
                <BaseField label={t("form.admin")}>
                  <BaseSelect
                    options={adminOptions}
                    placeholder={t("form.admin_placeholder")}
                    loading={isLoadingAdmins}
                    value={field.value ? [String(field.value)] : []}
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

          <GridItem colSpan={2}>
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

        <VStack alignItems="start" gap={2}>
          <Controller
            control={control}
            name="enable_multi_site_management"
            render={({ field }) => (
              <Checkbox
                checked={field.value}
                onCheckedChange={(e: any) => field.onChange(e.checked)}>
                {t("form.enable_multi_site_management")}
              </Checkbox>
            )}
          />

          <Controller
            control={control}
            name="require_sla_configuration"
            render={({ field }) => (
              <Checkbox
                checked={field.value}
                onCheckedChange={(e: any) => field.onChange(e.checked)}>
                {t("form.require_sla_configuration")}
              </Checkbox>
            )}
          />

          <Controller
            control={control}
            name="enable_procurement_integration"
            render={({ field }) => (
              <Checkbox
                checked={field.value}
                onCheckedChange={(e: any) => field.onChange(e.checked)}>
                {t("form.enable_procurement_integration")}
              </Checkbox>
            )}
          />
        </VStack>

        <HStack width="full">
          <Button
            type="submit"
            loading={isPending}
            width={hideCancel ? "full" : "1/2"}>
            {t("add_company")}
          </Button>
          {!hideCancel && (
            <Button
              type="button"
              variant="outline"
              width="1/2"
              onClick={onCancel}>
              {t("translation:form.cancel")}
            </Button>
          )}
        </HStack>
      </VStack>
    </form>
  );
}
