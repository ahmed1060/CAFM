import { useEffect, useMemo, useRef } from "react";
import { useTranslation } from "react-i18next";
import {
  useForm,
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
  Container,
  Box,
} from "@chakra-ui/react";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { useUpdateSite } from "../hooks/sitesMutations";
import { useGetSiteDetails } from "../hooks/sitesQueries";
import { useGetAllCompanies } from "@/dashboard/companies/hooks/companiesQueries";
import { useParams, useNavigate } from "react-router";
import TopBar from "@/core/components/layout/pages/Topbar";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { useCompanySiteManagerOptions } from "../hooks/companySiteManagers";
import SiteDomainField from "../components/SiteDomainField";

//  schema validation
const getSiteSchema = (t: (key: string) => string) =>
  z.object({
    name: z.object({
      en: z.string().min(1, t("form.validation.required_en_name")),
      ar: z.string().min(1, t("form.validation.required_ar_name")),
    }),
    site_type: z.coerce
      .number()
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
    qr_scan_radius_meters: z.coerce.number().min(0).optional(),
    contract_type: z.coerce
      .number()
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
    company_id: z.coerce.number().min(1, t("form.validation.required_company")),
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
  });

type EditSiteFormValues = z.infer<ReturnType<typeof getSiteSchema>>;

export default function EditSite() {
  const { id } = useParams();
  const navigate = useNavigate();
  const { t } = useTranslation("sites");
  const { data: siteResponse, isLoading: isLoadingSite } = useGetSiteDetails(
    id!,
  );
  const { data: companiesData, isLoading: isLoadingCompanies } =
    useGetAllCompanies({});
  const { mutate: updateSite, isPending: isUpdating } = useUpdateSite(id!);
  const site = siteResponse?.data?.data;
  // The company is read-only here, so the site manager list is the site's company's.
  const { options: siteManagerOptions, isLoading: isLoadingUsers } =
    useCompanySiteManagerOptions(site?.company_id);

  const companyOptions = useMemo(() => {
    return (companiesData?.data?.data || []).map((company) => ({
      label: company.name,
      value: String(company.id),
    }));
  }, [companiesData]);


  const translatedSiteTypeOptions = useMemo(
    () => [
      { label: t("type.mall"), value: "1" },
      { label: t("type.hospital"), value: "2" },
      { label: t("type.residential"), value: "3" },
      { label: t("type.commercial"), value: "4" },
      { label: t("type.industrial"), value: "5" },
      { label: t("type.educational"), value: "6" },
      { label: t("type.office"), value: "7" },
    ],
    [t],
  );

  const translatedContractTypeOptions = useMemo(
    () => [
      { label: t("contract_types.standard"), value: "1" },
      { label: t("contract_types.premium"), value: "2" },
      { label: t("contract_types.basic"), value: "3" },
      { label: t("contract_types.custom"), value: "4" },
    ],
    [t],
  );

  const translatedWorkingHoursTypeOptions = useMemo(
    () => [
      { label: t("working_hours_types.hours"), value: "1" },
      { label: t("working_hours_types.shift"), value: "2" },
    ],
    [t],
  );

  const siteSchema = useMemo(() => getSiteSchema(t), [t]);

  const {
    register,
    handleSubmit,
    control,
    reset,
    setError,
    formState: { errors },
  } = useForm<EditSiteFormValues>({
    resolver: zodResolver(
      siteSchema,
    ) as unknown as Resolver<EditSiteFormValues>,
  });

  const isInitialized = useRef(false);

  useEffect(() => {
    if (site && !isInitialized.current) {
      reset({
        name: site.name,
        site_type: site.site_type,
        site_domain: site.site_domain ?? 1,
        address: site.address,
        city: site.city,
        country: site.country,
        qr_scan_radius_meters: site.qr_scan_radius_meters ?? 100,
        contract_type: site.contract_type,
        working_hours_type: site.working_hours_type,
        working_hours_start: site.working_hours_start?.slice(0, 5) || "08:00",
        working_hours_end: site.working_hours_end?.slice(0, 5) || "17:00",
        company_id: site.company_id,
        site_manager_id: site.site_manager_id || undefined,
      });
      isInitialized.current = true;
    }
  }, [site, reset]);

  const onSubmit = (values: FieldValues) => {
    updateSite(values, {
      onSuccess: () => {
        navigate("/sites");
      },
      onError: (error) => applyServerErrors(error, setError),
    });
  };

  if (isLoadingSite) return <BaseLoader h="100vh" size="lg" />;

  return (
    <Container fluid>
      <VStack alignItems="stretch" gap={6}>
        <TopBar
          title={t("edit_site.title", "Edit Site")}
          description={t(
            "edit_site.description",
            "Update site information and configurations.",
          )}
        />

        <Box bg="white" p={6} borderRadius="lg" shadow="sm">
          <form onSubmit={handleSubmit(onSubmit)}>
            <VStack gap={8} alignItems="stretch">
              {/* Basic Info Section */}
              <VStack alignItems="stretch" gap={4}>
                <Text
                  fontWeight="bold"
                  fontSize="lg"
                  borderBottom="1px solid"
                  borderColor="gray.100"
                  pb={2}
                >
                  {t("form.basic_information")}
                </Text>
                <SimpleGrid columns={{ base: 1, md: 2 }} gap={4}>
                  <BaseField
                    label={t("form.site_name_en")}
                    error={errors.name?.en?.message}
                    invalid={!!errors.name?.en}
                  >
                    <Input
                      placeholder={t("form.site_name_en")}
                      {...register("name.en")}
                    />
                  </BaseField>
                  <BaseField
                    label={t("form.site_name_ar")}
                    error={errors.name?.ar?.message}
                    invalid={!!errors.name?.ar}
                  >
                    <Input
                      placeholder={t("form.site_name_ar")}
                      {...register("name.ar")}
                    />
                  </BaseField>
                </SimpleGrid>

                <SimpleGrid columns={{ base: 1, md: 2 }} gap={4}>
                  <Controller
                    control={control}
                    name="site_type"
                    render={({ field }) => (
                      <BaseField
                        label={t("form.site_type")}
                        error={errors.site_type?.message}
                        invalid={!!errors.site_type}
                      >
                        <BaseSelect
                          options={translatedSiteTypeOptions}
                          placeholder={t("form.site_type")}
                          value={field.value ? [String(field.value)] : []}
                          onValueChange={(e) => field.onChange(e.value[0])}
                        />
                      </BaseField>
                    )}
                  />
                  <Controller
                    control={control}
                    name="company_id"
                    render={({ field }) => (
                      <BaseField
                        label={t("form.company")}
                        helperText={t("form.company_locked")}
                        error={errors.company_id?.message}
                        invalid={!!errors.company_id}
                      >
                        <BaseSelect
                          options={companyOptions}
                          placeholder={t("form.company")}
                          loading={isLoadingCompanies}
                          disabled
                          value={field.value ? [String(field.value)] : []}
                          onValueChange={(e) => field.onChange(e.value[0])}
                        />
                      </BaseField>
                    )}
                  />
                </SimpleGrid>

                <SiteDomainField
                  control={control}
                  name="site_domain"
                  error={errors.site_domain?.message}
                />

                <Controller
                  control={control}
                  name="contract_type"
                  render={({ field }) => (
                    <BaseField
                      label={t("form.contract_type")}
                      error={errors.contract_type?.message}
                      invalid={!!errors.contract_type}
                    >
                      <BaseSelect
                        options={translatedContractTypeOptions}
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
                  pb={2}
                >
                  {t("form.location")}
                </Text>
                <SimpleGrid columns={{ base: 1, md: 2 }} gap={4}>
                  <BaseField
                    label={t("form.address_en")}
                    error={errors.address?.en?.message}
                    invalid={!!errors.address?.en}
                  >
                    <Input
                      placeholder={t("form.address_en")}
                      {...register("address.en")}
                    />
                  </BaseField>
                  <BaseField
                    label={t("form.address_ar")}
                    error={errors.address?.ar?.message}
                    invalid={!!errors.address?.ar}
                  >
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
                    invalid={!!errors.city}
                  >
                    <Input placeholder={t("form.city")} {...register("city")} />
                  </BaseField>
                  <BaseField
                    label={t("form.country")}
                    error={errors.country?.message}
                    invalid={!!errors.country}
                  >
                    <Input
                      placeholder={t("form.country")}
                      {...register("country")}
                    />
                  </BaseField>
                </SimpleGrid>
                <BaseField
                  label={t("form.qr_scan_radius_meters")}
                  error={errors.qr_scan_radius_meters?.message}
                  invalid={!!errors.qr_scan_radius_meters}
                >
                  <Input
                    type="number"
                    step="any"
                    placeholder="100"
                    {...register("qr_scan_radius_meters", { valueAsNumber: true })}
                  />
                </BaseField>
              </VStack>

              {/* Working Hours Section */}
              <VStack alignItems="stretch" gap={4}>
                <Text
                  fontWeight="bold"
                  fontSize="lg"
                  borderBottom="1px solid"
                  borderColor="gray.100"
                  pb={2}
                >
                  {t("form.working_hours")}
                </Text>
                <Controller
                  control={control}
                  name="working_hours_type"
                  render={({ field }) => (
                    <BaseField
                      label={t("form.working_hours_type")}
                      error={errors.working_hours_type?.message}
                      invalid={!!errors.working_hours_type}
                    >
                      <BaseSelect
                        options={translatedWorkingHoursTypeOptions}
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
                    error={errors.working_hours_start?.message}
                  >
                    <Input type="time" {...register("working_hours_start")} />
                  </BaseField>
                  <BaseField
                    label={t("form.working_hours_end")}
                    error={errors.working_hours_end?.message}
                  >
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
                  pb={2}
                >
                  {t("form.site_manager")}
                </Text>
                <Controller
                  control={control}
                  name="site_manager_id"
                  render={({ field }) => (
                    <BaseField
                      label={t("form.site_manager")}
                      error={errors.site_manager_id?.message}
                      invalid={!!errors.site_manager_id}
                    >
                      <BaseSelect
                        options={siteManagerOptions}
                        placeholder={t("form.site_manager")}
                        loading={isLoadingUsers}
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

              <HStack pt={8} justifyContent="flex-end">
                <Button
                  type="button"
                  variant="outline"
                  onClick={() => navigate("/sites")}
                  px={12}
                >
                  {t("form.cancel")}
                </Button>
                <Button
                  type="submit"
                  loading={isUpdating}
                  colorPalette="teal"
                  px={12}
                >
                  {t("actions.save_changes", "Save Changes")}
                </Button>
              </HStack>
            </VStack>
          </form>
        </Box>
      </VStack>
    </Container>
  );
}
