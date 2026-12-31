import LoadErrorState from "@/core/components/ui/emptyStats/LoadErrorState";
import PageHeader from "@/core/components/layout/pages/PageHeader";
import { Badge, Container } from "@chakra-ui/react";
import { useNavigate, useParams } from "react-router";
import { useGetCompanyById } from "../hooks/companiesQueries";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import EditCompanyForm from "../components/EditCompanyForm";
import { useTranslation } from "react-i18next";
import { useEnumLabel } from "@/core/hooks/useEnumLabels";

export default function EditCompany() {
  const { t } = useTranslation("companies");
  const enumLabel = useEnumLabel();
  const { id } = useParams();
  const navigate = useNavigate();
  const { data, isFetching, error } = useGetCompanyById(id!);
  const company = data?.data?.data;
  const type = enumLabel("company_type", company?.type);
  const industry = enumLabel("company_industry", company?.industry);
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
          <Badge colorPalette="blue">{type}</Badge>
        )}
        {industry && (
          <Badge>{industry}</Badge>
        )}
      </PageHeader>
      <EditCompanyForm company={company!} />
    </Container>
  );
}
