import 'package:flutter/material.dart';
import 'package:tameer_client/domain/entities/auth/sites_response.dart';

import 'site_card.dart';

class SiteListWidget extends StatefulWidget {
  final Function(RegisterSite) onSelect;
  final List<RegisterSite> list;

  const SiteListWidget({super.key, required this.list, required this.onSelect});

  @override
  State<SiteListWidget> createState() => _SiteListWidgetState();
}

class _SiteListWidgetState extends State<SiteListWidget> {
  RegisterSite? _selectedSite;

  @override
  Widget build(BuildContext context) {
    if (_selectedSite != null) widget.onSelect(_selectedSite!);
    return ListView.builder(
      itemCount: widget.list.length,
      itemBuilder: (context, index) {
        final site = widget.list[index];
        return Padding(
          padding: const EdgeInsets.only(bottom: 12),
          child: SiteCard(
            site: site,
            isSelected: _selectedSite == site,
            onTap: () {
              setState(() {
                _selectedSite = site;
              });
            },
          ),
        );
      },
    );
  }
}
