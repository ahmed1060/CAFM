import { LuClipboardList, LuFileText } from "react-icons/lu";
import SubNav from "@/core/components/ui/navigation/SubNav";
import { useTranslation } from "react-i18next";
import { useParams } from "react-router-dom";

export default function PPMNav() {
  const { id } = useParams();
  const { t } = useTranslation("ppms");

  const navItems = [
    {
      label: t("nav.plans"),
      to: "/ppms",
      icon: LuClipboardList,
    },
    {
      label: t("nav.checklists"),
      to: "/ppms/checklist",
      icon: LuFileText,
    },
  ];

  if (id) {
    navItems[0].to = `/sites/${id}/ppm-plans`;
    navItems[1].to = `/sites/${id}/ppm-checklist`;
  }
  return <SubNav items={navItems} />;
}
