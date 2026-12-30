import LoadErrorState from "@/core/components/ui/emptyStats/LoadErrorState";
import PageHeader from "@/core/components/layout/pages/PageHeader";
import { Badge, Container } from "@chakra-ui/react";
import { useNavigate, useParams } from "react-router";
import { useGetCompanyById } from "../hooks/companiesQueries";
import {
  companyIndustryOptions,
  companyTypeOptions,
} from "../utils/company.constants";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import EditCompanyForm from "../components/EditCompanyForm";
import { useTranslation } from "react-i18next";

export default function EditCompany() {
  const { t } = useTranslation("companies");
  const { id } = useParams();
  const navigate = useNavigate();
  const { data, isFetching, error } = useGetCompanyById(id!);
  const company = data?.data?.data;
  const type = companyTypeOptions.find(
    (t) => t.value === company?.type?.toString(),
  );
  const industry = companyIndustryOptions.find(
    (t) => t.value === company?.industry?.toString(),
  );
  if (isFetching) {
    return <BaseLoader size="xl" h="100vh" />;
  }
  if (error && !data) return <LoadErrorState error={error} onBack={() => navigate("/clients")} />;
  return (
    <Container fluid>
      <PageHeader
        backButtonLabel={t("back_to_companies")}
        backButtonTo="/clients"
        title={company?.name ?? ""}
        description={t("edit_header.description")}
      >
        {type && (
          <Badge colorPalette="blue">
            {t(("types." + type?.value) as any)}
          </Badge>
        )}
        {industry && (
          <Badge>{t(("industries." + industry?.value) as any)}</Badge>
        )}
      </PageHeader>
      <EditCompanyForm company={company!} />
    </Container>
  );
}
