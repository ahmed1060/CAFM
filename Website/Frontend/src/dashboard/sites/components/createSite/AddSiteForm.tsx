import { useMemo } from "react";
import { useTranslation } from "react-i18next";
import {
  useForm,
  useWatch,
  Controller,
  type FieldValues,
  type Resolver,
} from "react-hook-form";
import { applyServerErrors } from "@/core/api/serverErrors";
import { zodResolver } from "@hookform/resolvers/zod";
import * as z from "zod";
import {
  Button,
  Input,
  VStack,
  SimpleGrid,
  HStack,
  Text,
} from "@chakra-ui/react";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { useAddSite, useAddSiteSLA } from "../../hooks/sitesMutations";
import { useGetAllCompanies } from "@/dashboard/companies/hooks/companiesQueries";
import { useCompanySiteManagerOptions } from "../../hooks/companySiteManagers";
import { siteTypeOptions } from "../../utils/sites.constants";
import SiteDomainField from "../SiteDomainField";

type CreateSiteFormValues = z.infer<ReturnType<typeof getSiteSchema>>;

const getSiteSchema = (t: (key: string) => string) =>
  z.object({
    name: z.object({
      en: z.string().min(1, t("form.validation.required_en_name")),
      ar: z.string().min(1, t("form.validation.required_ar_name")),
    }),
    site_type: z.coerce
      .number({ message: t("form.validation.required_site_type") })
      .min(1, t("form.validation.required_site_type")),
    site_domain: z.coerce
      .number({ message: t("form.validation.required_site_domain") })
      .min(1, t("form.validation.required_site_domain")),
    address: z.object({
      en: z.string().min(1, t("form.validation.required_en_address")),
      ar: z.string().min(1, t("form.validation.required_ar_address")),
    }),
    city: z.string().min(1, t("form.validation.required_city")),
    country: z.string().min(1, t("form.validation.required_country")),
    contract_type: z.coerce
      .number({ message: t("form.validation.required_contract_type") })
      .min(1, t("form.validation.required_contract_type")),
    working_hours_type: z.coerce
      .number()
      .min(1, t("form.validation.required_working_hours_type")),
    working_hours_start: z
      .string()
      .min(1, t("form.validation.required_working_hours_start")),
    working_hours_end: z
      .string()
      .min(1, t("form.validation.required_working_hours_end")),
    company_id: z.coerce
      .number({ message: t("form.validation.required_company") })
      .min(1, t("form.validation.required_company")),
    site_manager_id: z.preprocess(
      (val) =>
        val === "" || val === null || val === undefined || val === 0
          ? undefined
          : val,
      z.coerce
        .number()
        .min(1, t("form.validation.required_site_manager"))
        .optional(),
    ),
    // manager: z.object({
    //   name: z.string().min(1, t("form.validation.required_manager_name")),
    //   phone: z.string().min(1, t("form.validation.required_phone")),
    //   email: z.string().email(t("form.validation.invalid_email")),
    // }),
    sla: z.object({
      response_time_during: z.coerce.number().min(0),
      response_time_after: z.coerce.number().min(0),
      resolution_time_during: z.coerce.number().min(0),
      resolution_time_after: z.coerce.number().min(0),
    }),
  });

interface AddSiteFormProps {
  onSuccess?: () => void;
  onCancel?: () => void;
}

export default function AddSiteForm({ onSuccess, onCancel }: AddSiteFormProps) {
  const { t } = useTranslation("sites");
  const { data: companiesData, isLoading: isLoadingCompanies } =
    useGetAllCompanies({});
  const { mutate: mutateSite, isPending: isSitePending } = useAddSite();
  const { mutate: mutateSLA, isPending: isSLAPending } = useAddSiteSLA();

  const companyOptions = useMemo(() => {
    return (companiesData?.data?.data || []).map((company) => ({
      label: company.name,
      value: String(company.id),
    }));
  }, [companiesData]);

  const isPending = isSitePending || isSLAPending;

  const sitesOptions = useMemo(
    () =>
      siteTypeOptions.map((type) => ({
        label: `${type.label}`,
        value: type.value,
      })),
    [t],
  );

  const ContractTypeOptions = useMemo(
    () => [
      { label: "Standard Support", value: "1" },
      { label: "Premium Support", value: "2" },
      { label: "Basic Support", value: "3" },
      { label: "Custom", value: "4" },
    ],
    [t],
  );

  const WorkingHoursTypeOptions = useMemo(
    () => [
      { label: "Hours", value: "1" },
      { label: "Shift Based", value: "2" },
    ],
    [t],
  );

  // Ensure react-hook-form derives the correct value type from Zod
  const siteSchema = useMemo(() => getSiteSchema(t), [t]);

  const {
    register,
    handleSubmit,
    control,
    setError,
    setValue,
    formState: { errors },
  } = useForm<CreateSiteFormValues>({
    resolver: zodResolver(
      siteSchema,
    ) as unknown as Resolver<CreateSiteFormValues>,
    defaultValues: {
      name: { en: "", ar: "" },
      site_type: undefined,
      site_domain: undefined,
      address: { en: "", ar: "" },
      city: "",
      country: "",
      contract_type: undefined,
      working_hours_type: 1,
      working_hours_start: "08:00",
      working_hours_end: "17:00",
      company_id: undefined,
      site_manager_id: undefined,
      sla: {
        response_time_during: 30,
        response_time_after: 60,
        resolution_time_during: 240,
        resolution_time_after: 480,
      },
    },
  });

  const selectedCompanyId = useWatch({ control, name: "company_id" });
  const {
    options: siteManagerOptions,
    isLoading: isLoadingUsers,
  } = useCompanySiteManagerOptions(selectedCompanyId);

  const onSubmit = (values: FieldValues) => {
    const { sla, site_manager_id, ...siteData } =
      values as CreateSiteFormValues;
    const payload = {
      ...siteData,
      ...(site_manager_id == null ? {} : { site_manager_id }),
    };

    mutateSite(payload, {
      onSuccess: (response: unknown) => {
        const res = response as {
          data?: { id?: number | string };
          id?: number | string;
        };
        const siteId = res.data?.id || res.id;
        if (siteId) {
          mutateSLA(
            {
              ...sla,
              site_id: siteId,
            },
            {
              onSuccess: () => {
                onSuccess?.();
              },
            },
          );
        } else {
          onSuccess?.();
        }
      },
      onError: (error) => applyServerErrors(error, setError),
    });
  };

  return (
    <form onSubmit={handleSubmit(onSubmit)}>
      <VStack gap={6} alignItems="stretch">
        {/* Basic Info Section */}
        <VStack alignItems="stretch" gap={4}>
          <Text
            fontWeight="bold"
            fontSize="lg"
            borderBottom="1px solid"
            borderColor="gray.100"
            pb={2}>
            {t("form.basic_information")}
          </Text>
          <SimpleGrid columns={{ base: 1, md: 2 }} gap={4}>
            <BaseField
              label={t("form.site_name_en")}
              error={errors.name?.en?.message}
              invalid={!!errors.name?.en}>
              <Input
                placeholder={t("form.site_name_en")}
                {...register("name.en")}
              />
            </BaseField>
            <BaseField
              label={t("form.site_name_ar")}
              error={errors.name?.ar?.message}
              invalid={!!errors.name?.ar}>
              <Input
                placeholder={t("form.site_name_ar")}
                {...register("name.ar")}
              />
            </BaseField>
          </SimpleGrid>

          <Controller
            control={control}
            name="site_type"
            render={({ field }) => (
              <BaseField
                label={t("form.site_type")}
                error={errors.site_type?.message}
                invalid={!!errors.site_type}>
                <BaseSelect
                  options={sitesOptions}
                  placeholder={t("form.site_type")}
                  value={field.value ? [String(field.value)] : []}
                  onValueChange={(e) => field.onChange(e.value[0])}
                />
              </BaseField>
            )}
          />
          <SiteDomainField
            control={control}
            name="site_domain"
            error={errors.site_domain?.message}
          />
          {/* company */}
          <Controller
            control={control}
            name="company_id"
            render={({ field }) => (
              <BaseField
                label={t("form.company")}
                error={errors.company_id?.message}
                invalid={!!errors.company_id}>
                <BaseSelect
                  autoSelectSingle
                  options={companyOptions}
                  placeholder={t("form.company")}
                  loading={isLoadingCompanies}
                  value={field.value ? [String(field.value)] : []}
                  onValueChange={(e) => {
                    field.onChange(e.value[0]);
                    // The site manager list belongs to the company, so a new company clears it.
                    setValue("site_manager_id", undefined);
                  }}
                />
              </BaseField>
            )}
          />
          {/* contract type */}
          <Controller
            control={control}
            name="contract_type"
            render={({ field }) => (
              <BaseField
                label={t("form.contract_type")}
                error={errors.contract_type?.message}
                invalid={!!errors.contract_type}>
                <BaseSelect
                  options={ContractTypeOptions}
                  placeholder={t("form.contract_type")}
                  value={field.value ? [String(field.value)] : []}
                  onValueChange={(e) => field.onChange(e.value[0])}
                />
              </BaseField>
            )}
          />
        </VStack>

        {/* Location Section */}
        <VStack alignItems="stretch" gap={4}>
          <Text
            fontWeight="bold"
            fontSize="lg"
            borderBottom="1px solid"
            borderColor="gray.100"
            pb={2}>
            {t("form.location")}
          </Text>
          <SimpleGrid columns={{ base: 1, md: 2 }} gap={4}>
            <BaseField
              label={t("form.address_en")}
              error={errors.address?.en?.message}
              invalid={!!errors.address?.en}>
              <Input
                placeholder={t("form.address_en")}
                {...register("address.en")}
              />
            </BaseField>
            <BaseField
              label={t("form.address_ar")}
              error={errors.address?.ar?.message}
              invalid={!!errors.address?.ar}>
              <Input
                placeholder={t("form.address_ar")}
                {...register("address.ar")}
              />
            </BaseField>
          </SimpleGrid>
          <SimpleGrid columns={{ base: 1, md: 2 }} gap={4}>
            <BaseField
              label={t("form.city")}
              error={errors.city?.message}
              invalid={!!errors.city}>
              <Input placeholder={t("form.city")} {...register("city")} />
            </BaseField>
            <BaseField
              label={t("form.country")}
              error={errors.country?.message}
              invalid={!!errors.country}>
              <Input placeholder={t("form.country")} {...register("country")} />
            </BaseField>
          </SimpleGrid>
        </VStack>

        {/* Working Hours Section */}
        <VStack alignItems="stretch" gap={4}>
          <Text
            fontWeight="bold"
            fontSize="lg"
            borderBottom="1px solid"
            borderColor="gray.100"
            pb={2}>
            {t("form.working_hours")}
          </Text>
          <Controller
            control={control}
            name="working_hours_type"
            render={({ field }) => (
              <BaseField
                label={t("form.working_hours_type")}
                error={errors.working_hours_type?.message}
                invalid={!!errors.working_hours_type}>
                <BaseSelect
                  options={WorkingHoursTypeOptions}
                  placeholder={t("form.working_hours_type")}
                  value={field.value ? [String(field.value)] : []}
                  onValueChange={(e) => field.onChange(e.value[0])}
                />
              </BaseField>
            )}
          />
          <SimpleGrid columns={{ base: 1, md: 2 }} gap={4}>
            <BaseField
              label={t("form.working_hours_start")}
              error={errors.working_hours_start?.message}>
              <Input type="time" {...register("working_hours_start")} />
            </BaseField>
            <BaseField
              label={t("form.working_hours_end")}
              error={errors.working_hours_end?.message}>
              <Input type="time" {...register("working_hours_end")} />
            </BaseField>
          </SimpleGrid>
        </VStack>

        {/* Site Manager Section */}
        <VStack alignItems="stretch" gap={4}>
          <Text
            fontWeight="bold"
            fontSize="lg"
            borderBottom="1px solid"
            borderColor="gray.100"
            pb={2}>
            {t("form.site_manager")}
          </Text>
          <Controller
            control={control}
            name="site_manager_id"
            render={({ field }) => (
              <BaseField
                label={t("form.site_manager")}
                error={errors.site_manager_id?.message}
                invalid={!!errors.site_manager_id}>
                <BaseSelect
                  options={siteManagerOptions}
                  placeholder={t("form.site_manager")}
                  loading={isLoadingUsers}
                  disabled={!selectedCompanyId}
                  value={field.value ? [String(field.value)] : []}
                  onValueChange={(e) =>
                    field.onChange(
                      e.value?.[0] ? parseInt(e.value[0], 10) : undefined,
                    )
                  }
                />
              </BaseField>
            )}
          />
        </VStack>

        {/* SLA Section */}
        <VStack alignItems="stretch" gap={4}>
          <Text
            fontWeight="bold"
            fontSize="lg"
            borderBottom="1px solid"
            borderColor="gray.100"
            pb={2}>
            {t("form.sla_configuration")}
          </Text>
          <SimpleGrid columns={{ base: 1, md: 2 }} gap={4}>
            <BaseField
              label={t("form.response_time_during")}
              error={errors.sla?.response_time_during?.message}>
              <Input type="number" {...register("sla.response_time_during")} />
            </BaseField>
            <BaseField
              label={t("form.response_time_after")}
              error={errors.sla?.response_time_after?.message}>
              <Input type="number" {...register("sla.response_time_after")} />
            </BaseField>
            <BaseField
              label={t("form.resolution_time_during")}
              error={errors.sla?.resolution_time_during?.message}>
              <Input
                type="number"
                {...register("sla.resolution_time_during")}
              />
            </BaseField>
            <BaseField
              label={t("form.resolution_time_after")}
              error={errors.sla?.resolution_time_after?.message}>
              <Input type="number" {...register("sla.resolution_time_after")} />
            </BaseField>
          </SimpleGrid>
        </VStack>

        <HStack pt={4}>
          <Button type="submit" loading={isPending} width="1/2">
            {t("actions.add_site")}
          </Button>
          <Button
            type="button"
            variant="outline"
            width="1/2"
            onClick={onCancel}>
            {t("form.cancel")}
          </Button>
        </HStack>
      </VStack>
    </form>
  );
}
